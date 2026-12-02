---
title: Collect newsletter signups with Mailchimp
tags: mailchimp, newsletter, signup, mailing list, audience id, api key, opt-in
page: admin/settings/mailchimp
---

**Mailchimp** adds your site's newsletter signups to your Mailchimp audience.

## Set it up

1. In Mailchimp, create an API key (Profile, then Extras, then API keys). The full key is only shown once.
2. In Mailchimp, copy your **Audience ID** from the audience's settings.
3. On **Mailchimp Settings**, enter the **API Key** and **Audience ID**.
4. Tick **Take newsletter signups** and press **Save Settings**.

## Options

- **Double opt-in:** the visitor confirms by email before they are subscribed.
- **Require consent:** signups are refused unless the form's consent box is ticked. Your site's design decides whether the form has one.
- **Use bot protection:** checks signups with your site's bot protection. Switch off if the signup form shows no check, or every signup will fail.

Someone who unsubscribed and signs up again is sent a confirmation email. Mailchimp keys can expire: if signups stop working, create a new key and save it here. Your campaigns are managed in Mailchimp.
