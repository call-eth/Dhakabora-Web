# Request Form Setup Guide - Dhakabora Website

## Files Created/Modified

1. **request.html** - Responsive order request form with file upload capability
2. **process_request.php** - Backend PHP script to handle form submission and send to Telegram
3. **css/request.css** - Styling for the request form

---

## Setup Instructions

### Step 1: Get Telegram Bot Token

1. Open Telegram and search for **@BotFather**
2. Start the conversation and use `/newbot`
3. Follow the prompts to create a bot
4. **Copy the Bot Token** (looks like: `123456789:ABCdef-gHIjklMNOpqrstUVWxyz`)

### Step 2: Get Your Telegram Chat ID

1. Open Telegram and search for **@userinfobot**
2. Start the conversation - it will show your Telegram User ID
3. **Copy your Chat ID/User ID** (a number like: `987654321`)

### Step 3: Configure the PHP Script

1. Open **process_request.php**
2. Find these lines (around line 105-106):
   ```php
   $botToken = 'YOUR_BOT_TOKEN'; // Get from @BotFather
   $chatId = 'YOUR_CHAT_ID';     // Get from @userinfobot
   ```
3. Replace `YOUR_BOT_TOKEN` with your actual bot token
4. Replace `YOUR_CHAT_ID` with your actual chat ID
5. Save the file

### Step 4: Upload to Your Server

1. Upload both `request.html` and `process_request.php` to your web server
2. Make sure your server has PHP support (most shared hosting does)
3. Ensure the directory is writable for logging (optional, for `order_requests.log`)

### Step 5: Test the Form

1. Open the request form in your browser
2. Fill out the form and submit
3. Check your Telegram account - you should receive the message

---

## Features

✅ **Responsive Design** - Works on all devices (mobile, tablet, desktop)  
✅ **Bootstrap Integration** - Professional styling with Bootstrap 5  
✅ **Form Validation** - Client-side and server-side validation  
✅ **File Upload** - Drag and drop file upload support  
✅ **Telegram Integration** - Messages sent directly to your Telegram account  
✅ **Error Handling** - Comprehensive error messages  
✅ **Security** - Input sanitization and XSS prevention  
✅ **Logging** - Optional request logging to text file  

---

## Form Fields

- **Full Name** (Required) - Validates non-empty input
- **Phone Number** (Required) - Any format accepted
- **Company Name** (Optional) - For B2B customers
- **Email Address** (Optional) - Validated email format
- **Order Details** (Required) - Large text area for detailed requirements
- **File Upload** (Optional) - Up to 5GB file attachment

---

## Telegram Message Format

When a request is submitted, you'll receive a formatted message like:

```
📋 New Order Request from Dhakabora Website

👤 Full Name: John Doe
📱 Phone: +251 912 345 678
🏢 Company: ABC Construction
📧 Email: john@example.com
📝 Order Details:
Need 500kg of aluminum sheets, 2mm thickness

⏰ Received at: 2024-01-28 14:30:45
🌐 Submission IP: 192.168.1.1
```

---

## Troubleshooting

### "Failed to send request" Error
- Check that Bot Token and Chat ID are correct
- Verify your server has internet access
- Check PHP error logs for curl errors

### Form not submitting
- Ensure `process_request.php` is in the same directory as `request.html`
- Check browser console (F12) for JavaScript errors
- Verify the form has `action="process_request.php"` attribute

### File upload not working
- Check PHP `php.ini` settings for `upload_max_filesize` and `post_max_size`
- Ensure write permissions on the server directory

### No message received in Telegram
- Double-check Bot Token and Chat ID
- Send a test message to your bot first to activate chat
- Ensure bot has message sending permissions

---

## Security Notes

⚠️ **IMPORTANT:**
- Never commit Bot Token to public repositories
- Consider using environment variables for sensitive data:
  ```php
  $botToken = getenv('TELEGRAM_BOT_TOKEN');
  $chatId = getenv('TELEGRAM_CHAT_ID');
  ```
- Implement rate limiting for production use
- Add CSRF token validation for additional security

---

## Optional Enhancements

1. **Email Notification**
   - Send confirmation email to user after submission

2. **Database Storage**
   - Save all requests to database for record keeping

3. **Attachment Handling**
   - Send file attachments to Telegram directly

4. **Multi-language**
   - Add language selection dropdown

5. **reCAPTCHA**
   - Add Google reCAPTCHA to prevent spam

---

## Support

For questions or issues:
- Check Telegram Bot API documentation: https://core.telegram.org/bots/api
- Review PHP documentation: https://www.php.net/
- Test with Telegram Bot API debugger: Send message to your bot and check updates

---

**Last Updated:** January 28, 2026
