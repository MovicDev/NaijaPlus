<html>
<body>
    <h2>New Comment Received</h2>
    <p><strong>Event ID:</strong> {{ $comment->event_id }}</p>
    <p><strong>Name:</strong> {{ $comment->user_name }}</p>
    <p><strong>Email:</strong> {{ $comment->email }}</p>
    <p><strong>Rating:</strong> {{ $comment->rating ?? 'N/A' }}</p>
    <p><strong>Comment:</strong></p>
    <p>{{ $comment->comment }}</p>

    <p>Approve or manage this comment by logging into the admin dashboard.</p>
</body>
</html>