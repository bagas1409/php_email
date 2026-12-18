/**
 * worker/email-worker.js
 * Script Cloudflare Email Worker: parse email masuk dengan postal-mime,
 * lalu kirim payload JSON ke public/api/webhook_email.php via HTTPS POST.
 *
 * Environment variables yang wajib diset di Cloudflare Worker:
 * - WEBHOOK_URL    : https://domain-kamu.com/api/webhook_email.php
 * - WEBHOOK_SECRET : Secret acak yang sama dengan WEBHOOK_SECRET di .env PHP
 */

import PostalMime from "postal-mime";

export default {
  async email(message, env, ctx) {
    const email = await PostalMime.parse(message.raw);

    const payload = {
      to_address: message.to || "",
      from_address: email.from?.address || message.from || "",
      from_name: email.from?.name || "",
      subject: email.subject || "(Tanpa Subjek)",
      body_text: email.text || "",
      body_html: email.html || "",
    };

    const response = await fetch(env.WEBHOOK_URL, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-Webhook-Secret": env.WEBHOOK_SECRET,
      },
      body: JSON.stringify(payload),
    });

    if (!response.ok) {
      const errorText = await response.text();
      console.error(`Webhook gagal (${response.status}): ${errorText}`);
    }
  },
};
