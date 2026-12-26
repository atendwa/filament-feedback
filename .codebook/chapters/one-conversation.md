---
title: One conversation
summary: From the form to "resolved", and the three classes that do it all.
kind: feature
needs: [what-it-is]
---

```codebook
step: src/Livewire/SubmitForm.php#SubmitForm.submit | Checks the fields, bots and the number of tries
step: src/Actions/SubmitFeedback.php#SubmitFeedback.execute | Saves it and tells people
step: src/Actions/AddComment.php#AddComment.execute | Every reply and every note, from both sides
step: src/Actions/ChangeStatus.php#ChangeStatus.resolve | Closes it with a last comment
```

The form inside a panel, [GiveFeedback](src/Filament/Actions/GiveFeedback.php#GiveFeedback), uses the same action, but has **no limit** on the number of tries.

## Who is speaking

```codebook
show: src/Actions/AddComment.php#AddComment.execute
focus: $fromSubmitter =
focus: reopenIfFinished
```

If no staff member is given, the comment counts as one from the submitter. So code that adds an answer for staff must pass the person, or the
answer appears as if the submitter had written it.

A reply from the submitter opens a resolved conversation again.

## Resolving needs words

```codebook
show: src/Actions/ChangeStatus.php#ChangeStatus.resolve
focus: internal:
```

The comment goes to the submitter as the last reply. Did they want no replies, it becomes a note instead.

```quiz
ask: Your code calls `AddComment` with a text for the submitter, and leaves out `$staff`. What happens?
right: It is saved as if the submitter had written it, and staff are alerted
wrong: It is sent, signed as "the team"
wrong: It throws, because an answer needs a person
why: `$fromSubmitter` is simply "no staff member was given".
```
