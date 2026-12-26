---
title: Who sees what
summary: Permissions for staff, and one link that opens a conversation to anyone who has it.
kind: feature
needs: [one-conversation]
---

```codebook
show: src/Policies/FeedbackPolicy.php#FeedbackPolicy.view
focus: is_anonymous
```

Staff need permissions such as `ViewAny:Feedback`. They are asked with `can()`, so Filament Shield, spatie/laravel-permission and plain gates all work.
**Until somebody defines them, nobody sees the inbox**, administrators neither.

A person sees their own feedback only if it is not anonymous. That also goes for "My feedback": what somebody sent anonymously is not in their list, because a person
next to them could see it.

## The private link

```codebook
show: src/Models/Feedback.php#Feedback.threadUrl
```

The link is the key. It is signed, has no end date, and needs no sign-in: whoever gets the forwarded mail can read and answer. That is the price of answering people who
stay anonymous.

> [!careful]
> The signature is made with `APP_KEY`, and so is the encryption of `contact_email`. After a change of the key every old link fails, and the address cannot be read.
> Laravel's `APP_PREVIOUS_KEYS` prevents that.

## The nickname

[Alias](src/Support/Alias.php#Alias) makes one of 144 names, such as "Calm Heron", from the ID of the feedback. Two people can have the same. Tell them apart by the
reference, never by the name. It is saved with the feedback, so a change of the lists does not rename anybody.

```list
of: policies
```

```quiz
ask: A signed-in person sent something anonymously, and does not find it under "My feedback". Is that a mistake?
right: No. Anonymous feedback is left out on purpose, and the private link opens it
wrong: Yes, the list should show it with the nickname
wrong: No, it appears after staff have answered
why: `MyFeedbackResource.getEloquentQuery` takes only feedback that is not anonymous.
```
