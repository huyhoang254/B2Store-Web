# 🎄 Quick Setup Guide

## Step-by-Step Setup (5 minutes)

### 1️⃣ Create Discord Application

1. Visit: https://discord.com/developers/applications
2. Click **"New Application"**
3. Name it: `TC Hub` (or your preferred name)
4. Click **"Create"**

### 2️⃣ Get OAuth Credentials

1. In your Discord application, go to **"OAuth2"** → **"General"**
2. Copy your **Client ID**
3. Copy your **Client Secret** (click "Reset Secret" if needed)
4. Under **"Redirects"**, add:
   - For local: `http://localhost:8000/callback.php`
   - For production: `https://yourdomain.com/callback.php`
5. Click **"Save Changes"**

### 3️⃣ Configure the Website

1. Open `config.php` in a text editor
2. Replace these values:
   ```php
   define('DISCORD_CLIENT_ID', 'PASTE_YOUR_CLIENT_ID_HERE');
   define('DISCORD_CLIENT_SECRET', 'PASTE_YOUR_CLIENT_SECRET_HERE');
   define('DISCORD_REDIRECT_URI', 'http://localhost:8000/callback.php');
   ```
3. Save the file

### 4️⃣ Run the Server

**Option A: PHP Built-in Server (Easiest)**
```bash
# Open terminal/command prompt in the tc-hubweb folder
php -S localhost:8000
```

**Option B: XAMPP/WAMP**
1. Copy `tc-hubweb` folder to `htdocs` (XAMPP) or `www` (WAMP)
2. Start Apache
3. Visit: `http://localhost/tc-hubweb`

**Option C: Production Server**
1. Upload all files to your web hosting
2. Update `DISCORD_REDIRECT_URI` in `config.php` to your domain
3. Update Discord redirect URL to match

### 5️⃣ Test It!

1. Open your browser
2. Go to: `http://localhost:8000` (or your URL)
3. Click **"Sign in with Discord"**
4. Authorize the application
5. You should see the dashboard! 🎉

## 🎨 Customization Tips

### Change Website Name
Edit `index.php` - Find and replace `TC HUB` with your name

### Add Your Logo
Replace the 🎅 emoji in `index.php` with:
```html
<img src="your-logo.png" alt="Logo">
```

### Modify Colors
Edit `css/style.css` - Change the CSS variables:
```css
--christmas-red: #c41e3a;    /* Your color */
--christmas-green: #165b33;  /* Your color */
--christmas-gold: #ffd700;   /* Your color */
```

### Add More Scripts
Copy a script card in `index.php` and modify:
- `.card-title` - Script name
- `.card-description` - Description
- `img src` - Thumbnail URL
- `.card-date` - Upload date
- `.card-views` - View count

## 🔧 Troubleshooting

### ❌ "Invalid state parameter"
- Clear your browser cookies
- Try signing in again

### ❌ "Failed to get access token"
- Double-check Client ID and Secret
- Verify redirect URI matches exactly
- Check if cURL is enabled: `php -m | grep curl`

### ❌ White screen / No styles
- Check if `css/style.css` exists
- Open browser console (F12) for errors
- Verify file paths are correct

### ❌ Snow not falling
- Check if JavaScript is enabled
- Open browser console for errors
- Ensure `js/script.js` is loaded

## 📱 Mobile Testing

Test on mobile by:
1. Find your local IP: `ipconfig` (Windows) or `ifconfig` (Mac/Linux)
2. Use: `http://YOUR_IP:8000` on mobile
3. Update Discord redirect to include this URL

## 🚀 Going Live (Production)

1. **Get a domain** (Namecheap, GoDaddy, etc.)
2. **Get hosting** (shared hosting, VPS, or cloud)
3. **Upload files** via FTP/SFTP
4. **Update config.php** with production URL
5. **Update Discord** redirect URL
6. **Enable HTTPS** (Let's Encrypt is free!)
7. **Test thoroughly**

## 🎁 Next Steps

- [ ] Add real script data
- [ ] Set up database for dynamic content
- [ ] Create upload functionality
- [ ] Add user roles (admin, user)
- [ ] Implement download tracking
- [ ] Add categories/filters
- [ ] Create admin panel

## 💡 Pro Tips

1. **Use HTTPS** in production for security
2. **Backup regularly** - especially config.php
3. **Test on multiple browsers** (Chrome, Firefox, Safari)
4. **Optimize images** before uploading
5. **Monitor Discord API limits**

## 🆘 Need Help?

- Discord Developer Docs: https://discord.com/developers/docs
- PHP Manual: https://www.php.net/manual/
- Check browser console (F12) for errors

---

**You're all set! Enjoy your Christmas-themed premium hub! 🎄✨**
