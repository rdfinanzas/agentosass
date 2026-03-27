# Meta API Integration - Environment Variables

## Related Documentation

- **[WhatsApp Coexistence (MSC)](./WHATSAPP_COEXISTENCE_MSC.md)** - Complete guide to Multi-Solution Conversations
- **[AI Agent Flow](./AI_AGENT_FLOW.md)** - AI Agent integration with Meta channels

---

## Required Variables

Add these to your `.env` file:

```bash
# Meta API Configuration
META_GRAPH_API_VERSION=v18.0
META_APP_ID=
META_APP_SECRET=
META_WEBHOOK_VERIFY_TOKEN=
META_DEFAULT_ACCESS_TOKEN=
```

## How to Get These Values

### 1. Create Meta App
1. Go to: https://developers.facebook.com/apps
2. Click "Create App"
3. Select "Business" type

### 2. Enable Products
In your Meta App settings:

**For Instagram:**
- Navigate to: Products → Instagram
- Click "Set Up" or "Add"
- Choose: "Instagram Messaging"
- Select or Create your Instagram Business Account

**For Messenger:**
- Navigate to: Products → Messenger
- Click "Set Up" or "Add"
- Select or Create your Facebook Page

### 3. Configure Webhooks

**Instagram Webhook:**
- URL: `https://yourdomain.com/webhooks/instagram`
- Verify Token: Use a random string for `META_WEBHOOK_VERIFY_TOKEN`
- Subscription fields: `messages`, `messaging_postbacks`

**Messenger Webhook:**
- URL: `https://yourdomain.com/webhooks/messenger`
- Use the same verify token
- Subscription fields: `messages`, `messaging_postbacks`

### 4. Get Access Tokens

**For Instagram:**
1. Go to: Users → Business Accounts
2. Click "Generate New Token"
3. Select permissions: `instagram_basic`, `pages_read_engagement`, `pages_manage_metadata`
4. Copy the token to `META_DEFAULT_ACCESS_TOKEN`

**For Messenger:**
1. Go to: Messenger → Settings
2. Add your Facebook Page
3. Click "Generate Token"
4. Copy the token

### 5. Get App Credentials

**App ID and App Secret:**
1. In your Meta App dashboard
2. Go to: Settings → Basic
3. Copy `App ID` → `META_APP_ID`
4. Copy `App Secret` → `META_APP_SECRET`

**Webhook Verify Token:**
1. Generate a random string (at least 16 characters)
2. Use this as your `META_WEBHOOK_VERIFY_TOKEN`
3. This will be used to verify webhook ownership

## Testing

After configuration, test webhooks:

```bash
# Instagram webhook verification
curl "https://yourdomain.com/webhooks/instagram?hub_mode=subscribe&hub_verify_token=YOUR_TOKEN&hub_challenge=CHALLENGE"

# Messenger webhook verification
curl "https://yourdomain.com/webhooks/messenger?hub_mode=subscribe&hub_verify_token=YOUR_TOKEN&hub_challenge=CHALLENGE"
```

Should return the challenge token on success.

## Notes

- The webhooks must be publicly accessible (no authentication middleware)
- Meta uses HTTPS for production webhooks
- Access tokens expire, consider implementing token refresh
- Always use the correct API version (v18.0 as configured)


somos una empresa de 20 años, su dueño es juanjo moriena, estamos en posadas misiones, atendemos de lunes a vienes de 8 a 12 y de 17 a 20hs, trabajamos con todas las tarjetas y todas las obras sociales. estamos ubicado en costaner 2020