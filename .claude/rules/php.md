---
paths:
    - "src/**/*.php"
    - "tests/**/*.php"
---

# PHP code

- Don't write comments or docblocks, in any language. Use a clear name, a small method
  or a test instead. This rule replaces the rule about comments in `AGENTS.md`. Put
  knowledge that the code can't show in these rules.
- Make properties private and add getters and setters. A setter returns `static`. Don't
  use public properties or property hooks. The exception is a `LiveProp`, which Symfony
  UX needs to be public.
- Don't write static factory methods. Use a constructor and setters.
- Before you add a helper class, check if a method in the repository is enough.
- PHP follows the Symfony coding standards (`@Symfony`), which extend PSR-12.
  `.php-cs-fixer.dist.php` has the rules, and a hook runs php-cs-fixer after each edit.
