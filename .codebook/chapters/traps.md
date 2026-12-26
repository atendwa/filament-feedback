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

`resources/dist/feedback.css` is what applications get, and it is committed. After a change of the CSS, or of classes in a view, run `npm run build` and commit the result. The utilities are in
the layer `components` on purpose, so that the theme of an application wins.

## Settings of one plugin are shared

`cluster()`, `sort()` and `navigationGroup()` write into the configuration. With two panels the last one wins for both.

## Published copies grow old

An application that published the views keeps its copy. A corrected view does not reach it. Say so in the changelog when a view changes.

## Turning the form off

`public.enabled` removes the form but keeps the conversations, because people have links in their mail. Never tie the two together.
