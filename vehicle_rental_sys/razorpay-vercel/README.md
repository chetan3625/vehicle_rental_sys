# Razorpay Vercel API

A minimal Vercel serverless API to create Razorpay orders, verify payments, and handle webhooks.

Deployment
1. Copy `.env.example` to `.env` and set your `RAZORPAY_KEY_ID` and `RAZORPAY_KEY_SECRET`. Optionally set `WEBHOOK_SECRET`.
2. Deploy to Vercel (use `vercel` CLI or Git integration). Endpoints will be available at `/api/create-order`, `/api/verify-payment`, and `/api/webhook`.

Usage
- Call `/api/create-order` with JSON { car_id, days } to create an order. Returns Razorpay order object and amount.
- After checkout, client calls `/api/verify-payment` with payment details for server-side verification.
- Configure `/api/webhook` in Razorpay Dashboard for event notifications.
