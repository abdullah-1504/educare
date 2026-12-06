# Learning Hub modules course format (`format_educare`)

The program course's format. It is **Custom sections** (`format_topics`) with two additions, outside editing
mode: a module's own page (`course/section.php`) shows the **module page**, and the course page opens the
person's **current module**.

| Page | What it shows |
|---|---|
| A module the person can open (a top-level section whose items are subsections) | The module page: a card per step with its activities, inside the theme's module layout (the six steps at the top, every module on the right) |
| A module not open yet (core's restricted-section page) | The same layout with every step "Not open yet" and a card saying when the module opens; none of its activities |
| The course page (`course/view.php?id=`, what "My modules" opens) | Redirects to the person's current module page: the module of their next step, or else the Program home's current module (`theme_educare\local\program::current_module()`). It stays when no module gets the module page |
| The course page with `section`, `expandsection`, the editing switch or a role switch | Custom sections' course page, unchanged |
| Section 0, the wellness section, a step's own page | Custom sections' pages, unchanged |
| Any page in editing mode | Custom sections' editor, unchanged |

Everything else is inherited from Custom sections: course settings, editing, drag and drop, the course index
and the section names' in-place editing. `lib.php`, `format.php` and the renderer repeat Custom sections' own
for this format's name. The redirect is `classes/hook_callbacks.php` on core's `before_course_viewed` hook
(`db/hooks.php`), which `course/view.php` dispatches after `require_login()` and before any output. The one
output class, `classes/output/courseformat/content.php`, chooses the template;
the module page's data and template belong to the theme (`theme_educare\local\module_page`,
`theme_educare/module_page`), next to the Program home.

**Requires `theme_educare`** (the module page's data, template and strings). The module page renders inside
any theme, but it is styled by EduCare's.

No Moodle core file is modified. `scripts/build-program.php` sets the program course to this format.
