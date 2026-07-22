# Langflow + Telegram: Daily OpenCode News

## Goal
Send daily OpenCode news to Telegram using the existing Langflow flow with an added API Request component.

## Architecture

### Flow (Langflow)
```
Chat Input → News Search → Type Convert → API Request (Telegram) → Chat Output
```

### Components

#### Chat Input
- Default text: "opencode AI noticias ultimas"
- Triggers the flow

#### News Search
- Mode: Google News RSS
- Query: from Chat Input
- Output: Table with title, link, published, summary

#### Type Convert
- Input: Table (from News Search)
- Output: Message (formatted text)
- Converts the table to a readable message

#### API Request (Telegram)
- Method: POST
- URL: `https://api.telegram.org/bot{TOKEN}/sendMessage`
- Headers: `Content-Type: application/json`
- Body:
```json
{
  "chat_id": "{CHAT_ID}",
  "text": "{message_text}",
  "parse_mode": "Markdown"
}
```

#### Chat Output
- Displays the result in Langflow playground

### Cron Job
- Runs daily at 9:00 AM (configurable)
- Executes the Langflow flow via API
- Location: Pi's crontab

## Setup Steps

### 1. Create Telegram Bot
1. Open Telegram, search for @BotFather
2. Send `/newbot`
3. Name: "OpenCode News Bot"
4. Username: `opencode_news_bot` (must end in `bot`)
5. Save the token: `123456:ABC-DEF...`

### 2. Get Chat ID
1. Open Telegram, find your new bot
2. Send `/start`
3. Visit: `https://api.telegram.org/bot{TOKEN}/getUpdates`
4. Find `chat.id` in the response

### 3. Configure Langflow Flow
1. Open Langflow at `http://192.168.0.134:7860`
2. Edit "Buscador de Noticias OpenCode" flow
3. Add API Request component after Type Convert
4. Configure POST to Telegram API
5. Test the flow

### 4. Set Up Cron
```bash
# Edit crontab
crontab -e

# Add line (runs at 9:00 AM daily)
0 9 * * * curl -s -X POST http://localhost:7860/api/v1/run/{FLOW_ID} -H "x-api-key: {API_KEY}" -H "Content-Type: application/json" -d '{"input_value":"opencode AI noticias","input_type":"chat","output_type":"chat","tweaks":{}}' > /dev/null 2>&1
```

## Credentials (to be filled)

| Item | Value |
|------|-------|
| Telegram Bot Token | `TBD` |
| Telegram Chat ID | `TBD` |
| Langflow Flow ID | `447074ff-a5db-433f-bed5-cbba47ef9d72` |
| Langflow API Key | `sk-8yItJcDddBm4fy91WAp8UF4HBP0n3YKkVq4sFdoFIKg` |

## Error Handling
- If Telegram API fails, the flow still completes (Chat Output shows the result)
- Cron job logs to `/dev/null` (can redirect to a log file for debugging)
- Langflow stores run history for debugging

## Security
- Bot token stored in Langflow flow data (not in code)
- Chat ID obtained once and hardcoded in the flow
- API key for Langflow stored in README.md
