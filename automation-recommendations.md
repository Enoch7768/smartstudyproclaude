# Claude Code Automation Recommendations

I've analyzed your codebase and identified the top automations for each category. Here are my top 1-2 recommendations per type:

## Codebase Profile

- **Type**: PHP 8.2
- **Framework**: Custom plain PHP (no framework, no Composer packages)
- **Key Libraries**: SQLite, Groq AI API, DPO Pay gateway, custom page builder
- **Project Size**: ~80 PHP files across app/, resources/, routes/, tests/

---

### 🔌 MCP Servers

#### context7
**Why**: Your Groq AI companion integration requires up-to-date model documentation and API reference lookups. context7 provides live documentation lookup for AI SDKs and libraries, which would help when working with Groq API calls, token management, and model-specific patterns across the `app/Integrations/Groq*.php` files.

**Install**: `claude mcp add context7`

---

### 🎯 Skills

#### groq-integration
**Why**: Your AI companion uses the Groq API (`GROQ_API_KEY`, `GROQ_MODEL` in `.env`). A dedicated skill could encapsulate the patterns for Groq API calls, token management, request validation, and error handling that appear across `app/Integrations/Groq*.php`. This would make it easy to invoke `/groq-integration` when adding AI features or debugging companion responses.

**Create**: `.claude/skills/groq-integration/SKILL.md`
**Invocation**: User-only
**Also available in**: None (custom skill)

```yaml
---
name: groq-integration
description: Encapsulates Groq AI API call patterns, token management, and error handling for the SmartStudyPro AI companion
disable-model-invocation: true
---
```

#### page-builder-draft
**Why**: The page builder with drafts, publishing, and revisions workflow (`app/Services/BlockRegistry.php`, `app/Services/BlockRenderer.php`, `database/migrations/*_create_builder_documents.sql`) involves repetitive edit operations. A skill could automate draft creation, version tracking, and publishing flows, reducing manual steps when modifying page builder configurations.

**Create**: `.claude/skills/page-builder-draft/SKILL.md`
**Invocation**: User-only
**Also available in**: None (custom skill)

```yaml
---
name: page-builder-draft
description: Automates draft creation, version tracking, and publishing flows for the page builder
disable-model-invocation: true
---
```

---

### ⚡ Hooks

#### PreToolUse: block builder file edits
**Why**: Your page builder stores drafts and revisions in `app/Services/BlockRegistry.php` and `app/Services/BlockRenderer.php`. A pre-tool-use hook could require confirmation before editing these files, preventing accidental loss of draft revisions and ensuring proper version tracking through the publishing workflow.

**Where**: `.claude/settings.json` - add to `preToolUse` section

#### PostToolUse: run page builder tests
**Why**: After editing block registry or renderer files, automatically running the related tests (`php tests/harness.php`) would catch regressions early. This hook would execute the test harness after any modification to builder-related files.

**Where**: `.claude/settings.json` - add to `postToolUse` section

---

### 🤖 Subagents

#### page-builder-reviewer
**Why**: The page builder component (`BlockRegistry`, `BlockRenderer`, associated views in `resources/views/admin/`) is complex and frequently modified. A dedicated subagent could perform parallel reviews of block builder changes, checking for consistency in the draft/publishing workflow, view template patterns, and database migration compatibility.

**Where**: `.claude/agents/page-builder-reviewer.md`

---

**Want more?** Ask for additional recommendations for any specific category (e.g., "show me more MCP server options" or "what other hooks would help?").

**Want help implementing any of these?** Just ask and I can help you set up any of the recommendations above.