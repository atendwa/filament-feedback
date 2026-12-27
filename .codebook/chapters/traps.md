---
title: Traps
summary: What looks safe to change, or looks as if it worked.
kind: reference
needs: [who-sees-what]
---

## Nothing is ever deleted

```codebook
show: src/Concerns/IsPrunable.php#IsPrunable.prunable
focus: 1 = 0
```

The models can be pruned, but this finds nothing on purpose: how long feedback is kept is for the application to decide, in its own subclass or command. Until then it stays forever, addresses too.

## A bot sees "thank you"

The form has a hidden field, `website`. If it is filled in, the page says thanks and saves nothing. A browser that fills in forms by itself could do the same to a person.

## The style is built by hand

`resources/dist/feedback.css` is what applications get, and it is committed. After a change of the CSS, or of classes in a view, run `npm run build` and commit the result. CI builds it again and fails when the two differ. The utilities are in
the layer `components` on purpose, so that the theme of an application wins.

## Which panel is it?

```codebook
show: src/Filament/Concerns/HasFeedbackNavigation.php#HasFeedbackNavigation.registerRoutes
```

The plugin's settings belong to one panel, but Filament asks a resource for its cluster without saying which panel it means. While it registers pages and routes, no panel is the current one.
`FeedbackPlugin.whileOn` fills that in. Never write the settings into the config instead: the last panel would win for all.

## A mail is written outside every panel

The team's alert is sent from the public form or a queue worker, where the current panel is the default one, and that one may have no inbox. So
`FeedbackPlugin.inboxPanel` looks for a panel that has it. Do the same for every link into a panel from outside.

## A mail reads Markdown

```codebook
show: src/Support/PlainText.php#PlainText.forMail
```

Laravel turns `[text](address)` in a mail into a link, and a panel notification shows HTML. A visitor writes the title and the message, so every line that holds
them goes through `PlainText`. Do the same for each new mail, or anyone can send your staff a link in your name.

## Published copies grow old

An application that published the views keeps its copy. A corrected view does not reach it. Say so in the changelog when a view changes.

## Turning the form off

`public.enabled` removes the form but keeps the conversations, because people have links in their mail. Never tie the two together.
