# Scripts — concept-extensions

Утиліти монорепо. Composer-команди краще ганяти в Docker (`docker compose exec app …`), де є потрібні PHP-розширення.

Карта пакетів → split-репо: [`../packages.json`](../packages.json).

| Скрипт | Роль |
|--------|------|
| `align-package-deps.sh` | Вирівняти `require` у `composer.json` |
| `update-package-locks.sh` | Оновити **root** `composer.lock` |
| `create-split-repos.sh` | Один раз: створити порожні GitHub-репо в org |
| `split-packages.sh` | Локальний fallback split (звичайний реліз — через CI) |

### Locks

| Файл | У git? |
|------|--------|
| Root `composer.lock` | Так — один граф для Docker/CI монорепо |
| `packages/*/composer.lock` | Ні — libraries (як Symfony/Laravel); споживачам не потрібні |

---

## Реліз major/minor (один прохід)

Крос-залежності `php-concept/extension-*` у тегу мають бути вже `^N` (не старі `^N-1`). Інакше apps/Composer падають.

Packagist/apps читають **`composer.json` з тегу**.

```
1. align-package-deps.sh
2. commit + git push origin main
3. git tag vX.Y.Z && git push origin vX.Y.Z
   → CI (.github/workflows/split.yml) сплітить усі пакети з тим самим тегом
```

Після зеленого Split — apps bump.

Опційно пізніше: `update-package-locks.sh` (лише root), якщо змінювались залежності монорепо.

`split-packages.sh` **не обовʼязковий** (fallback).

---

## `align-package-deps.sh`

**Що робить**

- У кожному `packages/*/composer.json` переписує `php-concept/extension-*` у `require` на один constraint.
- У кореневому `composer.json`: ті самі `require` + pin у `repositories[].options.versions` (`^X.Y` → path-версія `X.Y.0`).
- Composer / locks не чіпає.

**Звідки constraint**

1. За замовчуванням — останній git-тег монорепо: `v3.0.0` → `^3.0`, `v2.1.1` → `^2.1`.
2. Явно: `./scripts/align-package-deps.sh ^4.0` або `4.0` / `v4.0.0`.
3. Точково: `--set php-concept/extension-=^4.0`.

**Запуск**

```bash
./scripts/align-package-deps.sh
./scripts/align-package-deps.sh --dry-run
./scripts/align-package-deps.sh config          # один пакет (dirname у packages/)
./scripts/align-package-deps.sh --set php-concept/extension-=^4.0
```

Фільтр пакета: `config`, `extension-config` або dirname з `packages/`.

---

## `update-package-locks.sh`

Оновлює лише **root** `composer.lock` (`composer update --no-install`).

```bash
docker compose exec app ./scripts/update-package-locks.sh
docker compose exec app ./scripts/update-package-locks.sh --dry-run
```

Після `align-package-deps` (коли root `require` / path versions змінилися) — зручно одразу, бо root резолвить через **path**-репо, не Packagist.

---

## `create-split-repos.sh`

Одноразово перед першим split: для кожного запису в `packages.json` створює публічне репо `php-concept-extensions/<repo>` через `gh`, якщо ще немає.

```bash
./scripts/create-split-repos.sh
```

Потрібні: `gh` CLI + доступ до org.

---

## `split-packages.sh` (fallback)

Звичайний шлях — **CI**, не цей скрипт.

На `push` тега `v*` workflow `split.yml` для кожного пакета з `packages.json` робить splitsh-lite + push у `php-concept-extensions/<repo>` з тим самим тегом.

Локально — якщо CI зламався або потрібен один пакет:

```bash
./scripts/split-packages.sh --tag vX.Y.Z
./scripts/split-packages.sh --tag vX.Y.Z --dry-run
./scripts/split-packages.sh --tag vX.Y.Z extension-http
```

Без `--tag`: якщо на `HEAD` рівно один тег `v*` — бере його.

---

## Типові сценарії

### Вирівняти cross-deps після major-тега

```bash
./scripts/align-package-deps.sh
docker compose exec app ./scripts/update-package-locks.sh   # root lock під нові path versions
# review → commit → push main
git tag vN.0.1 && git push origin vN.0.1
# CI Split green → apps bump
```

### Звичайний реліз без зміни constraint-префікса

```bash
git push origin main
git tag vX.Y.Z && git push origin vX.Y.Z
# CI Split
```

### Новий пакет у монорепо

1. Додати `packages/<name>/` + запис у `packages.json`
2. `./scripts/create-split-repos.sh` (створить лише відсутні)
3. Commit → tag/push → CI Split

---

## Чого не робити

| ❌ | ✅ |
|----|----|
| Комітити `packages/*/composer.lock` | Лише root lock |
| Bump apps на `^N`, поки split ще з `^N-1` усередині | Спочатку extensions release, потім apps |
| Міняти path `versions` вручну «на око» | `align-package-deps.sh` синхронізує з constraint |
| Завжди ганяти `split-packages.sh` руками | Достатньо `git push origin vX.Y.Z` → CI |
