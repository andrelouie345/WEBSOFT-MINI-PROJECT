<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Borrow Receipt</title>
    <style>
        body { font-family: 'Helvetica', 'Arial', sans-serif; color: #333; line-height: 1.6; }
        .header { text-align: center; border-bottom: 2px solid #6366f1; padding-bottom: 20px; margin-bottom: 30px; }
        .logo { font-size: 24px; font-weight: bold; color: #6366f1; }
        .details { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        .details th, .details td { padding: 12px; border-bottom: 1px solid #eee; text-align: left; }
        .details th { background-color: #f8fafc; font-weight: bold; width: 30%; }
        .footer { text-align: center; font-size: 12px; color: #64748b; margin-top: 50px; border-top: 1px solid #eee; padding-top: 20px; }
        .status-active { color: #3b82f6; font-weight: bold; }
        .status-returned { color: #10b981; font-weight: bold; }
        .status-overdue { color: #f43f5e; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">PageTurner Library</div>
        <h2>Transaction Receipt</h2>
        <p>Receipt #{{ str_pad($borrow->id, 6, '0', STR_PAD_LEFT) }}</p>
        <p>Date: {{ now()->format('M d, Y h:i A') }}</p>
    </div>

    <h3>Borrower Details</h3>
    <table class="details">
        <tr>
            <th>Name</th>
            <td>{{ $borrow->user->name }}</td>
        </tr>
        <tr>
            <th>Email</th>
            <td>{{ $borrow->user->email }}</td>
        </tr>
    </table>

    <h3>Book Details</h3>
    <table class="details">
        <tr>
            <th>Title</th>
            <td>{{ $borrow->book->title }}</td>
        </tr>
        <tr>
            <th>Author</th>
            <td>{{ $borrow->book->author }}</td>
        </tr>
        <tr>
            <th>ISBN</th>
            <td>{{ $borrow->book->isbn }}</td>
        </tr>
    </table>

    <h3>Transaction Summary</h3>
    <table class="details">
        <tr>
            <th>Borrowed At</th>
            <td>{{ \Carbon\Carbon::parse($borrow->borrowed_at)->format('M d, Y') }}</td>
        </tr>
        <tr>
            <th>Due Date</th>
            <td>{{ \Carbon\Carbon::parse($borrow->due_at)->format('M d, Y') }}</td>
        </tr>
        <tr>
            <th>Status</th>
            <td class="status-{{ $borrow->status }}">{{ ucfirst($borrow->status) }}</td>
        </tr>
        @if($borrow->status === 'returned')
        <tr>
            <th>Returned At</th>
            <td>{{ \Carbon\Carbon::parse($borrow->returned_at)->format('M d, Y') }}</td>
        </tr>
        @if($borrow->penalty > 0)
        <tr>
            <th>Penalty Applied</th>
            <td style="color: #f43f5e; font-weight: bold;">${{ number_format($borrow->penalty, 2) }}</td>
        </tr>
        @endif
        @endif
    </table>

    <div class="footer">
        <p>Thank you for using PageTurner Library.</p>
        <p>Please ensure all books are returned on or before the due date to avoid penalties.</p>
    </div>
</body>
</html>
