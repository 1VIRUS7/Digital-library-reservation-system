<?php
/**
 * Circulation - the service class with the library's business rules:
 * borrow, reserve, issue (hand over), return, cancel and renew.
 *
 * Every action that changes more than one table runs inside ONE database
 * transaction, and the copy row is locked with SELECT ... FOR UPDATE, so
 * two readers can never book the same copy at the same moment.
 */
class Circulation
{
    private Database $db;
    private Loan $loans;
    private BookCopy $copies;
    private Reservation $reservations;
    private Fine $fines;
    private Book $books;
    private User $users;
    private ActivityLog $log;

    public function __construct()
    {
        $this->db           = Database::getInstance();
        $this->loans        = new Loan();
        $this->copies       = new BookCopy();
        $this->reservations = new Reservation();
        $this->fines        = new Fine();
        $this->books        = new Book();
        $this->users        = new User();
        $this->log          = new ActivityLog();
    }

    // ------------------------------------------------------------------
    //  Rules
    // ------------------------------------------------------------------

    /** The reason why this reader cannot borrow the book now, or null if allowed. */
    public function borrowBlocker(int $userId, int $bookId): ?string
    {
        $common = $this->readerBlocker($userId);
        if ($common !== null) {
            return $common;
        }
        if ($this->loans->overdueCount($userId) > 0) {
            return 'You have a late book. Please return it before you borrow another one.';
        }
        $unpaid = (new Fine())->unpaidTotal($userId);
        if ($unpaid > MAX_UNPAID_FINES) {
            return 'Your unpaid fines (' . money($unpaid) . ') are above the limit of ' . money(MAX_UNPAID_FINES) . '. Please pay them at the desk first.';
        }
        $current = $this->loans->currentCount($userId);
        if ($current >= MAX_ACTIVE_LOANS) {
            return "You already have $current books booked or borrowed. The limit is " . MAX_ACTIVE_LOANS . ' at a time.';
        }
        if ($this->loans->userHasBook($userId, $bookId)) {
            return 'You already have a copy of this book (booked or borrowed).';
        }
        return null;
    }

    /** The reason why this reader cannot join the waiting list, or null if allowed. */
    public function reserveBlocker(int $userId, int $bookId): ?string
    {
        $common = $this->readerBlocker($userId);
        if ($common !== null) {
            return $common;
        }
        if ($this->copies->availableCount($bookId) > 0) {
            return 'A copy of this book is free now, so you can borrow it directly.';
        }
        if ($this->loans->userHasBook($userId, $bookId)) {
            return 'You already have a copy of this book (booked or borrowed).';
        }
        if ($this->reservations->userWaitingFor($userId, $bookId)) {
            return 'You are already on the waiting list for this book.';
        }
        if ($this->reservations->userWaitingCount($userId) >= MAX_WAITING_RESERVATIONS) {
            return 'You can wait for at most ' . MAX_WAITING_RESERVATIONS . ' books at the same time.';
        }
        return null;
    }

    private function readerBlocker(int $userId): ?string
    {
        $user = $this->users->find($userId);
        if (!$user || $user['status'] !== 'active') {
            return 'This account is blocked. Please contact the library.';
        }
        if ($user['role'] !== 'reader') {
            return 'Staff accounts cannot borrow online. Log in with a reader account, or use "New loan at the desk".';
        }
        return null;
    }

    // ------------------------------------------------------------------
    //  Reader actions
    // ------------------------------------------------------------------

    /** Books a free copy for pickup. Returns the new loan id. */
    public function borrow(int $userId, int $bookId, int $days): int
    {
        if (!LoanPolicy::isValidPeriod($days)) {
            throw new LibraryException('Please choose a valid loan period.');
        }
        $book = $this->books->find($bookId);
        if (!$book) {
            throw new LibraryException('This book does not exist.');
        }

        return $this->db->transaction(function () use ($userId, $bookId, $days, $book) {
            // Lock the reader row so a double click cannot pass the limits twice.
            $this->db->fetch('SELECT id FROM users WHERE id = ? FOR UPDATE', [$userId]);
            $reason = $this->borrowBlocker($userId, $bookId);
            if ($reason !== null) {
                throw new LibraryException($reason);
            }
            // Lock one free copy: nobody else can take it until we commit.
            $copy = $this->copies->lockAvailable($bookId);
            if (!$copy || !$this->copies->changeStatus((int) $copy['id'], 'available', 'reserved')) {
                throw new LibraryException('Sorry, there is no free copy of this book right now. You can join the waiting list instead.');
            }
            $loanId = $this->loans->createPending($userId, (int) $copy['id'], $days);
            $this->log->add($userId, 'borrow', sprintf('LN-%06d: booked "%s" (copy %s) for pickup', $loanId, $book['title'], $copy['barcode']));
            return $loanId;
        });
    }

    /** Joins the waiting list. Returns the new reservation id. */
    public function reserve(int $userId, int $bookId): int
    {
        $book = $this->books->find($bookId);
        if (!$book) {
            throw new LibraryException('This book does not exist.');
        }
        return $this->db->transaction(function () use ($userId, $bookId, $book) {
            $this->db->fetch('SELECT id FROM users WHERE id = ? FOR UPDATE', [$userId]);
            $reason = $this->reserveBlocker($userId, $bookId);
            if ($reason !== null) {
                throw new LibraryException($reason);
            }
            $id = $this->reservations->create($userId, $bookId);
            $this->log->add($userId, 'reservation', sprintf('RS-%06d: joined the waiting list for "%s"', $id, $book['title']));
            return $id;
        });
    }

    /** Adds RENEW_DAYS to an active loan (once, not late, nobody waiting). Returns the new due date. */
    public function renew(int $loanId, int $userId): string
    {
        return $this->db->transaction(function () use ($loanId, $userId) {
            $loan = $this->loans->lock($loanId);
            if (!$loan || (int) $loan['user_id'] !== $userId) {
                throw new LibraryException('Loan not found.');
            }
            if ($loan['status'] !== 'active') {
                throw new LibraryException('Only a book you already have can be renewed.');
            }
            if ((int) $loan['renew_count'] >= MAX_RENEWALS) {
                throw new LibraryException('This loan was already renewed ' . MAX_RENEWALS . ' time(s).');
            }
            if (LoanPolicy::daysLeft($loan['due_date']) < 0) {
                throw new LibraryException('A late book cannot be renewed. Please return it to the library.');
            }
            $detailed = $this->loans->findDetailed($loanId);
            if ($this->reservations->waitingCount((int) $detailed['book_id']) > 0) {
                throw new LibraryException('Other readers are waiting for this book, so it cannot be renewed.');
            }
            $newDue = LoanPolicy::dueDateFor(RENEW_DAYS, $loan['due_date']);
            $this->db->execute('UPDATE loans SET due_date = ?, renew_count = renew_count + 1 WHERE id = ?', [$newDue, $loanId]);
            $this->log->add($userId, 'renew', sprintf('%s: "%s" renewed until %s', $loan['code'], $detailed['title'], $newDue));
            return $newDue;
        });
    }

    /** Cancels a booking that was not picked up yet. $userId = null means the librarian/system does it. */
    public function cancelLoan(int $loanId, ?int $userId, ?int $staffId = null, string $reason = 'cancelled'): void
    {
        $this->db->transaction(function () use ($loanId, $userId, $staffId, $reason) {
            $loan = $this->loans->lock($loanId);
            if (!$loan || ($userId !== null && (int) $loan['user_id'] !== $userId)) {
                throw new LibraryException('Booking not found.');
            }
            if ($loan['status'] !== 'pending') {
                throw new LibraryException('Only a booking that was not picked up yet can be cancelled.');
            }
            $this->db->execute("UPDATE loans SET status = 'cancelled', notes = ? WHERE id = ?", [mb_substr($reason, 0, 255), $loanId]);
            $this->log->add($userId ?? $staffId, 'cancel', $loan['code'] . ': booking ' . $reason);
            $this->releaseCopy((int) $loan['copy_id'], $staffId);
        });
    }

    public function cancelReservation(int $reservationId, ?int $userId, ?int $staffId = null): void
    {
        $res = $this->reservations->find($reservationId);
        if (!$res || ($userId !== null && (int) $res['user_id'] !== $userId)) {
            throw new LibraryException('Reservation not found.');
        }
        if (!$this->reservations->markCancelled($reservationId)) {
            throw new LibraryException('Only a reservation that is still waiting can be cancelled.');
        }
        $this->log->add($userId ?? $staffId, 'cancel', $res['code'] . ': reservation cancelled');
    }

    // ------------------------------------------------------------------
    //  Librarian actions
    // ------------------------------------------------------------------

    /** The reader picked the book up: pending -> active. The return date starts today. */
    public function issue(int $loanId, int $staffId): string
    {
        return $this->db->transaction(function () use ($loanId, $staffId) {
            $loan = $this->loans->lock($loanId);
            if (!$loan || $loan['status'] !== 'pending') {
                throw new LibraryException('Only a booking waiting for pickup can be handed over.');
            }
            $due = LoanPolicy::dueDateFor((int) $loan['loan_days']);
            $this->db->execute(
                "UPDATE loans SET status = 'active', borrowed_at = NOW(), due_date = ?, issued_by = ? WHERE id = ?",
                [$due, $staffId, $loanId]
            );
            $this->copies->setStatus((int) $loan['copy_id'], 'on_loan');
            $d = $this->loans->findDetailed($loanId);
            $this->log->add($staffId, 'issue', sprintf('%s: "%s" handed to %s, return by %s', $loan['code'], $d['title'], $d['user_name'], $due));
            return $due;
        });
    }

    /**
     * The book came back: active -> returned. Calculates the delay and,
     * if late, records a fine. Then the copy goes to the next reader in
     * the waiting list, or back to the shelf.
     */
    public function returnLoan(int $loanId, int $staffId): array
    {
        return $this->db->transaction(function () use ($loanId, $staffId) {
            $loan = $this->loans->lock($loanId);
            if (!$loan || $loan['status'] !== 'active') {
                throw new LibraryException('Only a book that is on loan can be returned.');
            }
            $daysLate = LoanPolicy::daysLate($loan['due_date']);
            $fine     = LoanPolicy::fineFor($daysLate);

            $this->db->execute("UPDATE loans SET status = 'returned', returned_at = NOW() WHERE id = ?", [$loanId]);
            if ($daysLate > 0) {
                $this->fines->create($loanId, (int) $loan['user_id'], $daysLate, $fine);
            }
            $d = $this->loans->findDetailed($loanId);
            $text = $daysLate > 0
                ? sprintf('%s: "%s" returned %d day(s) late, fine %s', $loan['code'], $d['title'], $daysLate, money($fine))
                : sprintf('%s: "%s" returned on time', $loan['code'], $d['title']);
            $this->log->add($staffId, 'return', $text);

            $next = $this->releaseCopy((int) $loan['copy_id'], $staffId);
            return ['days_late' => $daysLate, 'fine' => $fine, 'next' => $next, 'loan' => $d];
        });
    }

    /** Lends a book at the desk: books a copy for the reader and hands it over at once. */
    public function deskLoan(int $readerId, int $bookId, int $days, int $staffId): int
    {
        return $this->db->transaction(function () use ($readerId, $bookId, $days, $staffId) {
            $loanId = $this->borrow($readerId, $bookId, $days);
            $this->issue($loanId, $staffId);
            return $loanId;
        });
    }

    /** Changes a copy by hand (available / maintenance / lost). */
    public function setCopyStatus(int $copyId, string $status, int $staffId): void
    {
        if (!in_array($status, BookCopy::MANUAL_STATUSES, true)) {
            throw new LibraryException('This status cannot be set by hand.');
        }
        $this->db->transaction(function () use ($copyId, $status, $staffId) {
            $copy = $this->db->fetch('SELECT * FROM book_copies WHERE id = ? FOR UPDATE', [$copyId]);
            if (!$copy) {
                throw new LibraryException('Copy not found.');
            }
            if (in_array($copy['status'], ['reserved', 'on_loan'], true)) {
                throw new LibraryException('This copy is booked or on loan. Finish or cancel that loan first.');
            }
            if ($copy['status'] === $status) {
                return;
            }
            $this->log->add($staffId, 'copy', sprintf('Copy %s: %s -> %s', $copy['barcode'], $copy['status'], $status));
            if ($status === 'available') {
                $this->releaseCopy($copyId, $staffId);   // may go straight to a waiting reader
            } else {
                $this->copies->setStatus($copyId, $status);
            }
        });
    }

    /** Adds copies and serves the waiting list with them. Returns how many went to waiting readers. */
    public function addCopies(int $bookId, int $count, string $note, int $staffId): int
    {
        return $this->db->transaction(function () use ($bookId, $count, $note, $staffId) {
            $ids = $this->copies->addCopies($bookId, $count, $note);
            $book = $this->books->find($bookId);
            $this->log->add($staffId, 'copy', sprintf('%d new copy(ies) of "%s"', $count, $book['title'] ?? ''));
            $served = 0;
            foreach ($ids as $id) {
                if ($this->releaseCopy($id, $staffId) !== null) {
                    $served++;
                }
            }
            return $served;
        });
    }

    /**
     * A copy became free. If readers are waiting for the book, the first one
     * gets a booking (pending loan) automatically; otherwise the copy goes
     * back on the shelf. Returns the reservation that was served, or null.
     */
    public function releaseCopy(int $copyId, ?int $staffId = null): ?array
    {
        return $this->db->transaction(function () use ($copyId, $staffId) {
            $copy = $this->copies->find($copyId);
            if (!$copy) {
                return null;
            }
            $next = $this->reservations->firstWaiting((int) $copy['book_id']);
            if ($next === null) {
                $this->copies->setStatus($copyId, 'available');
                return null;
            }
            $this->copies->setStatus($copyId, 'reserved');
            $loanId = $this->loans->createPending((int) $next['user_id'], $copyId, DEFAULT_LOAN_DAYS);
            $this->reservations->markFulfilled((int) $next['id'], $loanId);
            $this->log->add($staffId, 'reservation', sprintf('%s: copy %s is ready for %s (booking LN-%06d)', $next['code'], $copy['barcode'], $next['user_name'], $loanId));
            $next['loan_id'] = $loanId;
            return $next;
        });
    }

    /** Cancels the bookings that were not collected in time. Runs on every page load (cheap query). */
    public function expirePickups(): int
    {
        $count = 0;
        foreach ($this->loans->expiredPickups() as $row) {
            try {
                $this->cancelLoan((int) $row['id'], null, null, 'cancelled: pickup time expired');
                $count++;
            } catch (LibraryException $e) {
                // Another request already handled it.
            }
        }
        return $count;
    }
}
