# Agent instructions

## Commits

Always write commit messages in the [Conventional Commits](https://www.conventionalcommits.org/) format:

```
<type>(<optional scope>): <short imperative summary>
```

- Types: `feat`, `fix`, `docs`, `style`, `refactor`, `perf`, `test`, `build`, `ci`, `chore`, `revert`.
- Use a scope when it helps, e.g. `feat(api): …`, `fix(deploy): …`, `build(deps): …`.
- Mark breaking changes with `!` after the type/scope and a `BREAKING CHANGE:` footer.

## Formatting and linting

Run `npm run fix` and then `npm run check` before committing; `check` must pass. Formatting and lint settings live in `vite.config.js` (`fmt`, `lint`) and `mago.toml`; don't add separate Prettier, ESLint or other formatter configs.
