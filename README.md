![AutoSE7EN](./autose7en-banner.jpg)

# AutoSE7EN

> Autonomous agent infrastructure. A mesh of 7 specialized AI agents powered by Claude, orchestrating on-chain actions.

**Live:** [autose7en.xyz](https://autose7en.xyz)

---

## Features

- 🤖 **7 Specialized Agents** — Orchestrator, Market Scanner, Signal Hunter, Social Monitor, Code Runner, Research Agent, Action Executor
- 🔐 **Email OTP Login** — Disposable email blocked, 6-digit code via SMTP
- 👻 **Phantom Wallet Login** — Connect Solana wallet for instant access
- 💬 **Claude-powered Chat** — Real-time conversation with specialized agents
- 📊 **Admin Dashboard** — User analytics, waitlist, session monitoring
- 🎨 **Production UI** — Interactive SVG logo, magnetic text, explosion effects

## Tech Stack

- **Frontend:** Vanilla HTML/CSS/JS (no framework)
- **Backend:** PHP 8 (designed for shared hosting like Hostinger)
- **Storage:** JSON files (upgradeable to SQLite)
- **AI:** Anthropic Claude API
- **Wallet:** Phantom (Solana)

## Setup

### 1. Clone
```bash
git clone https://github.com/YOUR_USERNAME/autose7en.git
cd autose7en
```

### 2. Configure
```bash
cp config.example.php config.php
# Edit config.php with your real keys
```

Keys you need:
- `CLAUDE_API_KEY` — from [console.anthropic.com](https://console.anthropic.com/settings/keys)
- `SMTP_USER` / `SMTP_PASS` — your domain email for sending OTP codes
- `SESSION_SECRET` — generate a random 64-char string
- `ADMIN_KEY` — generate a different random key (for admin dashboard access)
- `ALLOWED_ORIGIN` — your domain (e.g. `https://yourdomain.com`)

Generate random keys: [generate-random.org](https://generate-random.org/api-key-generator)

### 3. Deploy
Upload everything to your PHP host's `public_html/` (or equivalent).

Make sure `data/` directory is writable (chmod 755).

### 4. Access
- Landing: `https://yourdomain.com/`
- Dashboard: `https://yourdomain.com/dashboard.html` (requires login)
- Admin: `https://yourdomain.com/admin.html` (requires ADMIN_KEY)

## Project Structure

```
├── index.html              Landing page
├── dashboard.html          Agent console (requires login)
├── admin.html              Admin panel (requires ADMIN_KEY)
├── config.example.php      Config template — copy to config.php
├── .htaccess               Apache rules (block /data/ access, etc.)
├── api/
│   ├── chat.php            Claude API proxy with 7 agent personas
│   ├── otp-send.php        Send OTP to email
│   ├── otp-verify.php      Verify OTP + create session
│   ├── wallet-login.php    Phantom wallet login
│   ├── me.php              Session check
│   ├── admin.php           Admin data endpoint
│   ├── waitlist.php        Waitlist signup
│   └── verify-holder.php   Verify $SE7EN token balance on-chain
└── data/                   JSON storage (gitignored)
```

## Security Notes

⚠ **Never commit:**
- `config.php` (has real API keys)
- `data/*.json` (has user PII)
- `.env` files

The provided `.gitignore` handles this. Double-check before your first push.

If you accidentally push a key:
1. **Immediately rotate the key** at the provider (Anthropic console, email, etc.)
2. Remove it from git history: `git filter-repo` or BFG Repo Cleaner
3. Force-push

## Rate Limits

- OTP send: 5 per hour per IP
- OTP verify: 10 attempts per hour per IP
- Wallet login: 10 per hour per IP
- Chat: 60 messages per hour per user

Adjust in `config.php`.

## License

MIT — see LICENSE file.

## Contributing

PRs welcome. Please don't include API keys in PRs.

---

Built with Claude by [@autose7en](https://x.com/autose7en)
