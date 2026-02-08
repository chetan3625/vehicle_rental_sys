const axios = require('axios');
require('dotenv').config();

module.exports = async (req, res) => {
  if (req.method !== 'POST') return res.status(405).end();
  const { car_id, days } = req.body;
  if (!car_id || !days) return res.status(400).json({ error: 'missing_fields' });

  // In a real app you'd validate car_id and fetch price from your DB.
  // For this example, the client should pass price_per_day or you can call your local PHP API to fetch price.
  const pricePerDay = req.body.price_per_day || req.query.price_per_day;
  if (!pricePerDay) return res.status(400).json({ error: 'missing_price' });

  const amount = Math.round(pricePerDay * days * 100); // paise

  try {
    const auth = Buffer.from(`${process.env.RAZORPAY_KEY_ID}:${process.env.RAZORPAY_KEY_SECRET}`).toString('base64');
    const r = await axios.post('https://api.razorpay.com/v1/orders', {
      amount, currency: 'INR', receipt: `rcpt_${Date.now()}_${car_id}`, payment_capture: 1
    }, { headers: { Authorization: `Basic ${auth}` } });

    return res.json({ order: r.data, amount: amount/100 });
  } catch (err) {
    console.error(err.response ? err.response.data : err.message);
    return res.status(500).json({ error: 'razorpay_error', detail: err.response ? err.response.data : err.message });
  }
};
