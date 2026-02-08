const crypto = require('crypto');
require('dotenv').config();

module.exports = async (req, res) => {
  if (req.method !== 'POST') return res.status(405).end();

  const payload = JSON.stringify(req.body);
  const signature = req.headers['x-razorpay-signature'];
  const expected = crypto.createHmac('sha256', process.env.WEBHOOK_SECRET || process.env.RAZORPAY_KEY_SECRET).update(payload).digest('hex');

  if (signature !== expected) {
    console.warn('Invalid webhook signature');
    return res.status(400).json({ error: 'invalid_signature' });
  }

  const event = req.body.event;
  // Handle events like payment.captured, payment.failed, refund.processed
  console.log('Webhook event:', event);

  // In a production flow you would update your DB or notify your main PHP app.

  res.json({ ok: true });
};
