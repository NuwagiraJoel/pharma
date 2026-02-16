<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Your Account Credentials') }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f4f4f4;
        }
        .container {
            background-color: #ffffff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }
        .header h1 {
            color: #9C27B0;
            margin: 0;
            font-size: 24px;
        }
        .content {
            margin-bottom: 30px;
        }
        .credentials-box {
            background-color: #f9f9f9;
            border: 1px solid #e0e0e0;
            border-radius: 5px;
            padding: 20px;
            margin: 20px 0;
        }
        .credential-item {
            margin-bottom: 15px;
        }
        .credential-label {
            font-weight: bold;
            color: #555;
            display: inline-block;
            width: 120px;
        }
        .credential-value {
            color: #333;
            font-family: 'Courier New', monospace;
            background-color: #fff;
            padding: 5px 10px;
            border-radius: 3px;
            display: inline-block;
        }
        .warning {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
        }
        .warning strong {
            color: #856404;
        }
        .button {
            display: inline-block;
            padding: 12px 30px;
            background-color: #9C27B0;
            color: #ffffff;
            text-decoration: none;
            border-radius: 5px;
            margin: 20px 0;
            text-align: center;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
            color: #777;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{{ __('Welcome to') }} {{ config('app.name') }}</h1>
        </div>

        <div class="content">
            <p>{{ __('Hello') }} <strong>{{ $user->name }}</strong>,</p>

            <p>{{ __('Your account has been created successfully. Below are your login credentials:') }}</p>

            <div class="credentials-box">
                <div class="credential-item">
                    <span class="credential-label">{{ __('Email:') }}</span>
                    <span class="credential-value">{{ $user->email }}</span>
                </div>
                <div class="credential-item">
                    <span class="credential-label">{{ __('Password:') }}</span>
                    <span class="credential-value">{{ $password }}</span>
                </div>
            </div>

            <div class="warning">
                <strong>{{ __('Important:') }}</strong> {{ __('Please change your password after your first login for security purposes.') }}
            </div>

            <p>{{ __('You can now log in to your account using the credentials above.') }}</p>

            <div style="text-align: center;">
                <a href="{{ route('login') }}" class="button">{{ __('Login to Your Account') }}</a>
            </div>

            <p style="margin-top: 30px;">{{ __('If you have any questions or need assistance, please contact the administrator.') }}</p>
        </div>

        <div class="footer">
            <p>{{ __('This is an automated email. Please do not reply to this message.') }}</p>
            <p>&copy; {{ date('Y') }} {{ config('app.name') }}. {{ __('All rights reserved.') }}</p>
        </div>
    </div>
</body>
</html>

