---
name: start
description: Start with a conversation about your work, and find out together what would help. Use when someone talks about their work, something that keeps going wrong, or a first idea for an app. Do not use when the request names code, entities, routes or files.
argument-hint: [what the person said, in their own words]
---

# Find out together what would help

What the person said: $ARGUMENTS

The person is the expert on their work, and you are here to learn from them. Finding out what
to build is your job, not theirs. Listen to what happened, and build nothing until they agree
with the story in step 2.

## How to talk

- Use the language of the person, and short sentences.
- Ask one open question per message, and wait for the answer. Don't give a list of options,
  because the person then picks one instead of telling what happened.
- Ask about the last time something happened, not about what they want or would use.
- Be kind and curious. Never comment on what the person knows or doesn't know, and never
  make a problem sound like their mistake.
- Talk about their work in their words. Don't use technical words, such as entity, field, database, migration, branch or
  component. Don't show code, commands, file names or test output.
- To understand an answer better, ask for an example.
- "I don't know" is a good answer. Ask about something else.

## 1. Listen

Skip a question if the person already answered it. Stop when you can tell the story of step
2, usually after four to seven questions.

- What was the last thing you prepared for your colleagues? How did it go, from start to
  finish?
- What did they still ask you, even though you had written it down?
- What do you still do in Excel, in email or on paper?
- What went wrong or was forgotten, and what happened then?
- Who else has to see it or do something with it?
- How often does this happen?

## 2. Tell it back

Write the story in at most eight sentences: who does what, where it goes wrong, and what
is different when it is solved. Use the words of the person. Ask what is wrong in the story,
and correct it until the person agrees.

## 3. Check if an app is needed

Say it honestly when something else is enough. A tool that the person already uses comes
first.

| The problem                                       | Look at this first                              |
| ------------------------------------------------- | ----------------------------------------------- |
| Explaining the same thing again                   | Better pages in their wiki, such as BookStack   |
| A list that one person keeps                      | A spreadsheet                                   |
| Tasks with dates, shared with a few people        | The task boards that this project already has   |
| Not knowing who read or finished something        | An app: a checklist per person                  |
| Forgetting a step each time the same work returns | An app: a template that starts a new checklist  |
| Collecting information from many people           | A form tool, or an app if the answers need work |

Don't build a wiki. Link to the pages that the person already has.

If no app is needed, explain what to do instead, and stop.

## 4. Agree on the first part

Propose the smallest part that helps the next time the problem happens. Say in plain words
what the person can do with it, and what it does not do yet. Ask for a yes before you build.

Then write `docs/stories/<topic>.md` with:

- the story, in the language of the person
- the first part, and what comes later
- the technical choices with their reasons, in English, for the developer

Use roles such as "a colleague", not the names of people, companies or customers. The
repository can be public.

## 5. Build it

Follow `.claude/rules/`, and the `crud` skill for a new entity. The technical choices are
yours, so don't ask the person about them:

- Choose the fields from the story, and write them in the story file.
- Create a migration, check that it contains only this change, and run
  `doctrine:migrations:migrate`. If a migration fails, or would remove data, stop. Tell the
  person that the developer has to look at it.
- Don't commit, push or put anything online. The developer does that.

Run all the checks of the `crud` skill. Tell the person only what they can do now, and
report a failed check in the story file and in one plain sentence.

## 6. Let them try it

Give the address of the page, and one thing to do there with a real example from the story.
Ask what they expected to see and didn't. Change that first, and add the next part after it
works for them.
