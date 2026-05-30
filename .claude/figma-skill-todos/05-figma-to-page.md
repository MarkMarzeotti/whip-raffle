# Skill: figma-to-page (Orchestrator)

## Purpose

Orchestrates the full pipeline: audit → build (if needed) → page creation → QA. This is the "one command" skill that runs everything end-to-end, but delegates heavy work to subagents to manage context.

## Skill Definition

- **Name:** `figma-to-page`
- **Trigger:** User wants to go from Figma design to a finished WordPress page
- **Input:** Figma plugin JSON, page name, post type, Figma URL (for QA screenshots)
- **Output:** WordPress page URL + QA report

## Important: Build This Last

This skill is the orchestrator. Build it only after skills 1-4 are working independently. It's also optional — running the skills manually in sequence works fine and gives you more control.

## What the Skill Must Do

### Overview

```
User provides: Plugin JSON + page name + Figma URL
                    │
                    ▼
           ┌─────────────┐
           │ figma-audit  │ ← subagent
           │              │
           │ Reads:       │
           │ - plugin JSON│
           │ - ai-data    │
           └──────┬───────┘
                  │
                  ▼
           Mapping file written to
           .claude/figma-maps/{name}.json
                  │
                  ▼
        ┌─────────────────┐
        │ Check: any items │
        │ in needsNewBlocks│
        │ or needsDecision?│
        └────┬────────┬────┘
           Yes       No
             │         │
             ▼         │
      ┌────────────┐   │
      │ ASK USER   │   │
      │ decisions  │   │
      └─────┬──────┘   │
            │           │
            ▼           │
     ┌─────────────┐    │
     │ figma-build │    │
     │ (subagent)  │    │
     └──────┬──────┘    │
            │           │
            ▼           │
     npm run build      │
     (rebuild ai-data)  │
            │           │
            ├───────────┘
            ▼
     ┌─────────────┐
     │ figma-post  │ ← subagent
     │             │
     │ Reads:      │
     │ - mapping   │
     │ - ai-data   │
     └──────┬──────┘
            │
            ▼
      Page URL returned
            │
            ▼
     ┌─────────────┐
     │ figma-qa    │ ← subagent
     │             │
     │ Compares:   │
     │ - Figma img │
     │ - Page img  │
     └──────┬──────┘
            │
            ▼
      ┌───────────┐
      │ QA PASS?  │
      └──┬─────┬──┘
        Yes    No
         │      │
         │      ▼
         │  Fix issues (max 3x)
         │  Re-run figma-qa
         │      │
         ▼      ▼
     Present final result
```

### Implementation with Subagents

The orchestrator runs in the main context but delegates work to subagents via the Agent tool. Each subagent gets a focused prompt with only the data it needs.

#### Phase 1: Audit

```
Agent(
  description: "Figma audit mapping",
  prompt: "You are running the figma-audit skill.
    Read .claude/tasks/01-figma-audit.md for instructions.
    Input plugin JSON: {json}
    Page name: {name}
    Write output to .claude/figma-maps/{name}.json and .claude/figma-maps/{name}-summary.md"
)
```

After the agent completes, read the summary to check for `needsDecision` or `needsNewBlocks`.

#### Phase 2: User Decisions (if needed)

If items need decisions, present them to the user in the main context:
- "Element X doesn't match an existing block. Should I: (a) create a new block, (b) create a component, (c) map it to [closest match]?"

Update the mapping file with decisions.

#### Phase 3: Build (if needed)

```
Agent(
  description: "Build new blocks",
  prompt: "You are running the figma-build skill.
    Read .claude/tasks/03-figma-build.md for instructions.
    Page name: {name}
    Read .claude/figma-maps/{name}.json for what needs building."
)
```

After build completes, run `npm run build` to regenerate `dist/ai-data.json`.

#### Phase 4: Page Creation

```
Agent(
  description: "Create WordPress page",
  prompt: "You are running the figma-post skill.
    Read .claude/tasks/02-figma-post.md for instructions.
    Page name: {name}
    Post type: {type}
    Post status: draft"
)
```

Capture the returned page URL.

#### Phase 5: QA

```
Agent(
  description: "Visual QA comparison",
  prompt: "You are running the figma-qa skill.
    Read .claude/tasks/04-figma-qa.md for instructions.
    Page URL: {url}
    Figma file key: {fileKey}
    Figma node ID: {nodeId}
    Page name: {name}"
)
```

#### Phase 6: Fix Loop (if QA fails)

If QA report has issues:
1. Read the QA report
2. For auto-fixable issues, spawn a targeted fix agent:
```
Agent(
  description: "Fix QA issues",
  prompt: "Fix these specific issues from the QA report:
    {list of issues with file paths and suggested fixes}
    After fixing, run npm run build.
    Follow coding standards in CLAUDE.md"
)
```
3. Re-run the QA agent (Phase 5)
4. Maximum 3 iterations

#### Phase 7: Report

Present to user:
- Page URL
- Summary of blocks used
- QA result (pass/fail with details)
- Any manual steps needed (e.g., "Create ACF field group for new block X")

## Error Recovery

- If audit fails: Show the error, ask user to check plugin JSON format
- If build fails (lint errors): Show errors, ask user to fix manually or retry
- If page creation fails: Check MCP connection, show error details
- If QA fails after 3 iterations: Show remaining issues as manual review items

## Context Management Strategy

The orchestrator itself stays lightweight (~200 tokens per phase):
- It reads summary files, not full data files
- Each subagent reads only what it needs
- Files on disk are the communication channel between phases
- The main context only holds: user input, phase status, final results

## Team Notes

- This skill can be invoked by any team member with MCP configured
- Plugin JSON must come from the shared Figma plugin
- The `.claude/figma-maps/` directory can be gitignored or committed (team preference)
- Consider committing mapping files for complex pages as documentation
