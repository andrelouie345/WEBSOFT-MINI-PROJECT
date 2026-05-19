<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>User Activity Report - {{ $user->name }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; margin: 20px; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 20px; }
        .header h1 { margin: 0; color: #333; }
        .header p { margin: 5px 0; color: #666; }
        .section { margin-bottom: 30px; }
        .section h2 { color: #333; border-bottom: 1px solid #ddd; padding-bottom: 10px; margin-bottom: 15px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table th, table td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        table th { background-color: #f5f5f5; font-weight: bold; }
        table tr:nth-child(even) { background-color: #f9f9f9; }
        .summary { background-color: #f5f5f5; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .summary-item { display: inline-block; margin-right: 30px; }
        .summary-item strong { font-size: 18px; color: #333; }
        .footer { margin-top: 40px; text-align: center; color: #999; font-size: 10px; border-top: 1px solid #ddd; padding-top: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>User Activity Report</h1>
        <p><strong>User:</strong> {{ $user->name }} ({{ $user->email }})</p>
        <p><strong>Role:</strong> {{ ucfirst($user->role) }}</p>
        <p><strong>Generated:</strong> {{ now()->format('F d, Y H:i:s') }}</p>
    </div>

    <div class="section">
        <h2>Activity Summary</h2>
        <div class="summary">
            <div class="summary-item">
                <strong>{{ $activities->count() }}</strong><br>
                Total Activities
            </div>
            <div class="summary-item">
                <strong>{{ $borrows->count() }}</strong><br>
                Total Borrows
            </div>
            <div class="summary-item">
                <strong>{{ $borrows->where('status', 'returned')->count() }}</strong><br>
                Books Returned
            </div>
            <div class="summary-item">
                <strong>{{ $borrows->where('status', 'borrowed')->count() }}</strong><br>
                Currently Borrowing
            </div>
        </div>
    </div>

    <div class="section">
        <h2>Recent Activities</h2>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Action</th>
                    <th>Description</th>
                </tr>
            </thead>
            <tbody>
                @foreach($activities->take(50) as $activity)
                    <tr>
                        <td>{{ $activity->created_at->format('M d, Y H:i') }}</td>
                        <td>{{ $activity->description }}</td>
                        <td>{{ $activity->log_name ?? 'N/A' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>Borrowing History</h2>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Book</th>
                    <th>Status</th>
                    <th>Due Date</th>
                    <th>Penalty</th>
                </tr>
            </thead>
            <tbody>
                @foreach($borrows as $borrow)
                    <tr>
                        <td>{{ $borrow->borrowed_at->format('M d, Y') }}</td>
                        <td>{{ $borrow->book?->title ?? 'Deleted Book' }}</td>
                        <td>{{ ucfirst($borrow->status) }}</td>
                        <td>{{ $borrow->due_at->format('M d, Y') }}</td>
                        <td>${{ number_format($borrow->penalty, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="footer">
        <p>PageTurner Library Management System - User Activity Report</p>
        <p>Generated on {{ now()->format('F d, Y H:i:s') }}</p>
    </div>
</body>
</html>
