<?php
include 'mailer.php';

if (sendEmail('your-email@example.com', '🎉 Test HR Email', '<p>This is a working test!</p>')) {
    echo "✅ Email sent successfully.";
} else {
    echo "❌ Email failed to send.";
}
