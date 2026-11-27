<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Plant Schedule Notification</title>
</head>
<body>
    <h1>Plant Schedule Ready</h1>
    <p>Hello {{ $user->name }},</p>
    <p>Your schedule for <strong>{{ $plantName }}</strong> has been saved successfully.</p>
    <p>It includes <strong>{{ $taskCount }}</strong> task(s) and is available in your Notifications page.</p>
    <p>
        <a href="{{ $url }}" style="display:inline-block;padding:10px 16px;background:#28a745;color:#fff;text-decoration:none;border-radius:6px;">
            View Notifications
        </a>
    </p>
    <p>Thank you for using GulayGuideAI.</p>
</body>
</html>
