const crypto = require('crypto');
require('dotenv').config();

module.exports = async (req, res) => {
  if (req.method !== 'POST') return res.status(405).end();
  const { razorpay_payment_id, razorpay_order_id, razorpay_signature } = req.body;
  if (!razorpay_payment_id || !razorpay_order_id || !razorpay_signature) return res.status(400).json({ error: 'missing_fields' });

  const hmac = crypto.createHmac('sha256', process.env.RAZORPAY_KEY_SECRET);
  hmac.update(`${razorpay_order_id}|${razorpay_payment_id}`);
  const expected = hmac.digest('hex');
  // DEBUG: log expected and received signatures to stdout (visible in Vercel logs). Remove this in production.
  console.log('verify-payment debug - order:', razorpay_order_id, 'payment:', razorpay_payment_id, 'expected:', expected, 'received:', razorpay_signature);
  if (expected !== razorpay_signature) return res.status(400).json({ error: 'invalid_signature' });

  // The API consumer should record the payment against the order in their DB.
  return res.json({ success: true });
};
