# Learning Hub modules course format (`format_educare`)

The program course's format. It is **Custom sections** (`format_topics`) with one addition: a module's own
page (`course/section.php`) shows the **module page**, outside editing mode.

| Page | What it shows |
|---|---|
| A module the person can open (a top-level section whose items are subsections) | The module page: the six-step tracker, a card per step with its activities, and a side panel |
| The course page, section 0, the wellness section, a step's own page, a module not open yet | Custom sections' pages, unchanged |
| Any page in editing mode | Custom sections' editor, unchanged |

Everything else is inherited from Custom sections: course settings, editing, drag and drop, the course index
and the section names' in-place editing. `lib.php`, `format.php` and the renderer repeat Custom sections' own
for this format's name. The one output class, `classes/output/courseformat/content.php`, chooses the template;
the module page's data and template belong to the theme (`theme_educare\local\module_page`,
`theme_educare/module_page`), next to the Program home.

**Requires `theme_educare`** (the module page's data, template and strings). The module page renders inside
any theme, but it is styled by EduCare's.

No Moodle core file is modified. `scripts/build-program.php` sets the program course to this format.
