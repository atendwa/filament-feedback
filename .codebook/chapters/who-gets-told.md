---
title: Who gets told
summary: Four messages, and why somebody may get none.
kind: feature
needs: [one-conversation]
---

```list
of: notifications
FeedbackReceived: To the submitter, with the private link. Only if they want replies and there is an address.
FeedbackReplied: To the submitter, for every answer that is not a note. By mail, and in the panel too if they were signed in and not anonymous.
StaffAlert: In the panel, to everyone with Respond:Feedback. Finds nobody without spatie/laravel-permission.
TeamAlert: By mail, to the addresses in feedback.notify_email.
```

## Staff hear nothing

```codebook
show: src/Support/Responders.php#Responders.all
focus: scopePermission
focus: Log::notice
```

With plain gates there is no way to ask "who may answer?", so the list is empty. Set `FEEDBACK_NOTIFY_EMAIL`. If the permission does not exist yet, the list is empty too, with a line in the log.

## Mails do not arrive

They are queued and tried **once**. Without a worker nothing goes out. After an error the message is in `failed_jobs`, and nobody is told.

> [!careful]
> The link in `TeamAlert` is made in the worker, which knows no panel and takes the **default** one. If the inbox is in another panel, making the link fails, and
> the mail with it. Give the default panel the inbox, or test this mail first.

Resolving saves the comment and queues its mail inside one transaction. With a queue in Redis, a fast worker can start before the comment is saved, and that mail is lost.
`after_commit` in the connection's settings prevents it.

```quiz
ask: An application uses plain gates and no `FEEDBACK_NOTIFY_EMAIL`. Somebody sends feedback. Who is told?
right: Nobody on the staff. It waits in the inbox
wrong: Everyone for whom the gate `Respond:Feedback` says yes
wrong: The administrators
why: A gate answers for one person. It cannot list all who pass it.
```
