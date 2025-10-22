<html>
<body>
    <h2>New Newsletter Subscription</h2>
    <p><strong>Name:</strong> {{ $subscription->name ?? 'N/A' }}</p>
    <p><strong>Email:</strong> {{ $subscription->email }}</p>
    <p><strong>Preferences:</strong> {{ json_encode($subscription->preferences) }}</p>

    <p>Manage subscriptions in the admin dashboard.</p>
</body>
</html>