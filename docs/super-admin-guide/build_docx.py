#!/usr/bin/env python3
"""Build the CCOD Super Administrator Guide DOCX from its Markdown source."""
from pathlib import Path
import re
from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn

ROOT = Path(__file__).resolve().parent
SOURCE = ROOT / "CCOD_Super_Administrator_Guide.md"
OUTPUT = ROOT / "CCOD_Super_Administrator_Guide.docx"
NAVY = "17324D"
RED = "C62828"
PALE = "EAF0F5"
MID = "526477"

def shade(cell, fill):
    tcPr = cell._tc.get_or_add_tcPr()
    shd = OxmlElement("w:shd")
    shd.set(qn("w:fill"), fill)
    tcPr.append(shd)

def set_cell_text(cell, text, bold=False, color=None):
    cell.text = ""
    p = cell.paragraphs[0]
    p.paragraph_format.space_after = Pt(2)
    add_inline(p, text)
    for run in p.runs:
        run.bold = bold
        if color:
            run.font.color.rgb = RGBColor.from_string(color)
        run.font.size = Pt(8.5)
    cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER

def add_inline(paragraph, text):
    # Render inline code and bold spans without interpreting arbitrary HTML.
    pattern = re.compile(r"(\`[^\`]+\`|\*\*[^*]+\*\*)")
    pos = 0
    for match in pattern.finditer(text):
        if match.start() > pos:
            paragraph.add_run(text[pos:match.start()])
        token = match.group(0)
        if token.startswith("\`"):
            run = paragraph.add_run(token[1:-1])
            run.font.name = "Consolas"
            run.font.size = Pt(8.5)
            run.font.color.rgb = RGBColor.from_string("8B1E3F")
        else:
            paragraph.add_run(token[2:-2]).bold = True
        pos = match.end()
    if pos < len(text):
        paragraph.add_run(text[pos:])

def set_repeat_table_header(row):
    trPr = row._tr.get_or_add_trPr()
    tblHeader = OxmlElement("w:tblHeader")
    tblHeader.set(qn("w:val"), "true")
    trPr.append(tblHeader)

def add_page_field(paragraph):
    paragraph.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    run = paragraph.add_run("Page ")
    fld = OxmlElement("w:fldSimple")
    fld.set(qn("w:instr"), "PAGE")
    run._r.addnext(fld)

def is_table_line(line):
    return line.strip().startswith("|") and line.strip().endswith("|")

def parse_table(lines, start):
    rows = []
    i = start
    while i < len(lines) and is_table_line(lines[i]):
        cells = [c.strip() for c in lines[i].strip().strip("|").split("|")]
        if not all(re.fullmatch(r":?-{3,}:?", c or "-") for c in cells):
            rows.append(cells)
        i += 1
    return rows, i

def add_table(doc, rows):
    if not rows:
        return
    cols = max(len(r) for r in rows)
    table = doc.add_table(rows=0, cols=cols)
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    table.style = "Table Grid"
    for ri, rowdata in enumerate(rows):
        cells = table.add_row().cells
        for ci in range(cols):
            value = rowdata[ci] if ci < len(rowdata) else ""
            set_cell_text(cells[ci], value, bold=(ri == 0),
                          color=("FFFFFF" if ri == 0 else None))
            if ri == 0:
                shade(cells[ci], NAVY)
            elif ri % 2 == 0:
                shade(cells[ci], "F3F6F8")
        if ri == 0:
            set_repeat_table_header(table.rows[0])
    doc.add_paragraph().paragraph_format.space_after = Pt(2)

def add_list_item(doc, text, ordered=False):
    style = "List Number" if ordered else "List Bullet"
    p = doc.add_paragraph(style=style)
    p.paragraph_format.space_after = Pt(2)
    add_inline(p, text)

def build():
    if not SOURCE.exists():
        raise SystemExit(f"Markdown source not found: {SOURCE}")
    lines = SOURCE.read_text(encoding="utf-8").splitlines()
    doc = Document()
    sec = doc.sections[0]
    sec.top_margin = Inches(.82)
    sec.bottom_margin = Inches(.78)
    sec.left_margin = Inches(.85)
    sec.right_margin = Inches(.85)

    styles = doc.styles
    normal = styles["Normal"]
    normal.font.name = "Aptos"
    normal.font.size = Pt(10.25)
    normal.font.color.rgb = RGBColor.from_string("243447")
    normal.paragraph_format.space_after = Pt(6)
    for name, size in [("Title", 28), ("Heading 1", 18), ("Heading 2", 13), ("Heading 3", 10.5)]:
        st = styles[name]
        st.font.name = "Aptos Display"
        st.font.size = Pt(size)
        st.font.bold = True
        st.font.color.rgb = RGBColor.from_string(RED if name == "Title" else NAVY)
        st.paragraph_format.keep_with_next = True
    styles["Heading 1"].paragraph_format.space_before = Pt(18)
    styles["Heading 1"].paragraph_format.space_after = Pt(8)
    styles["Heading 2"].paragraph_format.space_before = Pt(11)
    styles["Heading 2"].paragraph_format.space_after = Pt(5)

    header = sec.header.paragraphs[0]
    header.text = "CCOD  /  ADMINISTRATOR HANDBOOK"
    header.runs[0].font.name = "Aptos"
    header.runs[0].font.size = Pt(8)
    header.runs[0].font.bold = True
    header.runs[0].font.color.rgb = RGBColor.from_string(MID)
    footer = sec.footer.paragraphs[0]
    footer.add_run("CCOD Super Administrator Guide  •  ")
    footer.runs[0].font.size = Pt(8)
    footer.runs[0].font.color.rgb = RGBColor.from_string(MID)
    add_page_field(footer)

    # Designed cover page.
    doc.add_paragraph()
    doc.add_paragraph()
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(90)
    r = p.add_run("CCOD")
    r.bold = True
    r.font.name = "Aptos Display"
    r.font.size = Pt(18)
    r.font.color.rgb = RGBColor.from_string(RED)
    title = doc.add_paragraph(style="Title")
    title.add_run("Super Administrator\nGuide")
    subtitle = doc.add_paragraph()
    subtitle.paragraph_format.space_before = Pt(8)
    rr = subtitle.add_run("Client Portal • Features, access, notifications and operations")
    rr.font.size = Pt(12)
    rr.font.color.rgb = RGBColor.from_string(MID)
    doc.add_paragraph()
    note = doc.add_paragraph()
    note.paragraph_format.space_before = Pt(35)
    rn = note.add_run("ADMINISTRATOR REFERENCE")
    rn.bold = True
    rn.font.size = Pt(9)
    rn.font.color.rgb = RGBColor.from_string(RED)
    doc.add_paragraph("Prepared from the reviewed repository source. Deployment-specific schedules and settings must be verified on the live server.")
    doc.add_page_break()

    # Contents page with a standards-compliant complex Word TOC field.
    # Word populates this field when fields are updated/opened.
    doc.add_heading("Contents", level=1)
    p = doc.add_paragraph()
    r = p.add_run()
    begin = OxmlElement("w:fldChar")
    begin.set(qn("w:fldCharType"), "begin")
    begin.set(qn("w:dirty"), "true")
    r._r.append(begin)

    instr_run = OxmlElement("w:r")
    instr = OxmlElement("w:instrText")
    instr.set(qn("xml:space"), "preserve")
    instr.text = ' TOC \\o "1-3" \\h \\z \\u '
    instr_run.append(instr)
    p._p.append(instr_run)

    separate_run = OxmlElement("w:r")
    separate = OxmlElement("w:fldChar")
    separate.set(qn("w:fldCharType"), "separate")
    separate_run.append(separate)
    p._p.append(separate_run)

    placeholder = p.add_run("Right-click here and choose Update Field to build the table of contents.")
    placeholder.italic = True
    placeholder.font.color.rgb = RGBColor.from_string(MID)

    end_run = OxmlElement("w:r")
    end = OxmlElement("w:fldChar")
    end.set(qn("w:fldCharType"), "end")
    end_run.append(end)
    p._p.append(end_run)

    # Ask Word to refresh fields when the document is opened.
    settings = doc.settings._element
    update_fields = settings.find(qn("w:updateFields"))
    if update_fields is None:
        update_fields = OxmlElement("w:updateFields")
        settings.append(update_fields)
    update_fields.set(qn("w:val"), "true")
    doc.add_page_break()

    i = 0
    seen_first_heading = False
    while i < len(lines):
        line = lines[i].rstrip()
        if not line.strip() or line.strip() == "---":
            i += 1
            continue
        if is_table_line(line):
            rows, i = parse_table(lines, i)
            add_table(doc, rows)
            continue
        hm = re.match(r"^(#{1,3})\s+(.*)$", line)
        if hm:
            level = len(hm.group(1))
            text = hm.group(2).strip()
            if level == 1 and text == "CCOD Super Administrator Guide":
                i += 1
                continue
            doc.add_heading(text, level=level)
            seen_first_heading = True
            i += 1
            continue
        if line.startswith("> "):
            p = doc.add_paragraph()
            p.paragraph_format.left_indent = Inches(.2)
            p.paragraph_format.right_indent = Inches(.2)
            add_inline(p, line[2:])
            for r in p.runs:
                r.italic = True
                r.font.color.rgb = RGBColor.from_string(MID)
            i += 1
            continue
        if re.match(r"^\s*[-*]\s+", line):
            add_list_item(doc, re.sub(r"^\s*[-*]\s+", "", line), False)
            i += 1
            continue
        if re.match(r"^\s*\d+\.\s+", line):
            add_list_item(doc, re.sub(r"^\s*\d+\.\s+", "", line), True)
            i += 1
            continue
        p = doc.add_paragraph()
        add_inline(p, line)
        i += 1

    doc.core_properties.title = "CCOD Super Administrator Guide"
    doc.core_properties.subject = "Client portal administrator user guide"
    doc.core_properties.author = "CCOD Documentation"
    doc.save(OUTPUT)
    print(f"Generated {OUTPUT}")

if __name__ == "__main__":
    build()
