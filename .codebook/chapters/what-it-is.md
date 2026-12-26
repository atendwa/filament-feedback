---
title: What it is
summary: A form, a conversation and two lists.
kind: introduction
---

People tell an application what they think, with their name or without, and staff answer. For how to install and use it, read the README.

| Word | Meaning |
|---|---|
| Submitter | Who sent the feedback, signed in or not |
| Conversation | The page behind a private link, where the submitter reads answers and writes back |
| Inbox | All feedback, for staff with the permission |
| My feedback | What a signed-in person sent under their own name |
| Note | A comment that only staff see |

## Rules that must hold

1. An anonymous person's name is never shown, to staff either. Their user ID **is** stored, and the form tells them so.
2. Without the wish for replies there is no conversation, and staff cannot answer.
3. A submitter never sees a note.

## Where to go

| You want to change | Go to |
|---|---|
| What happens on sending, answering, resolving | `src/Actions`. The screens only call these |
| The public form and the conversation | `src/Livewire`, `resources/views/livewire` |
| The lists in the panel | `src/Filament/Resources`, `src/Support/InboxTable.php` |
| Where the pages appear in the panel | [FeedbackPlugin](src/Filament/FeedbackPlugin.php#FeedbackPlugin) and [HasFeedbackNavigation](src/Filament/Concerns/HasFeedbackNavigation.php#HasFeedbackNavigation) |
| Who may do what | [FeedbackPolicy](src/Policies/FeedbackPolicy.php#FeedbackPolicy) |
| Mails and alerts | `src/Notifications` |
| Any text | `resources/lang/en/feedback.php` |

```list
of: models
```

```list
of: resources
```

```list
of: providers
```

```list
of: packages
illuminate/support: Fixes which versions of Laravel work.
filament/filament: The public form uses its components too, so it depends on Filament although it is outside a panel.
```
