<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>System Activity Report</title>
    <style>
        body { font-family: 'Helvetica', 'Arial', sans-serif; color: #333; line-height: 1.4; font-size: 12px; }
        .header { text-align: center; border-bottom: 2px solid #6366f1; padding-bottom: 10px; margin-bottom: 20px; }
        .logo { font-size: 20px; font-weight: bold; color: #6366f1; }
        .table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .table th, .table td { padding: 8px; border: 1px solid #ddd; text-align: left; }
        .table th { background-color: #f8fafc; font-weight: bold; }
        .footer { text-align: center; font-size: 10px; color: #64748b; margin-top: 30px; border-top: 1px solid #eee; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">PageTurner Library</div>
        <h2>System Activity Report</h2>
        <p>Generated At: {{ now()->format('M d, Y h:i A') }}</p>
        <p>Showing last 100 activities</p>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th>Date / Time</th>
                <th>User</th>
                <th>Action</th>
                <th>Subject Type</th>
                <th>Subject ID</th>
            </tr>
        </thead>
        <tbody>
            @foreach($activities as $activity)
            <tr>
                <td>{{ $activity->created_at->format('Y-m-d H:i') }}</td>
                <td>{{ $activity->causer ? $activity->causer->name : 'System' }}</td>
                <td>{{ $activity->description }}</td>
                <td>{{ class_basename($activity->subject_type) }}</td>
                <td>{{ $activity->subject_id }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        <p>Confidential internal report.</p>
    </div>
</body>
</html>
