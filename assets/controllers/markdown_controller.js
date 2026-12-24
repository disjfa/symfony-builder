import { Controller } from "@hotwired/stimulus";
import EasyMDE from "easymde";
import "easymde/dist/easymde.min.css";
import "../styles/easymde.css";
import bold from "../icons/bi/type-bold.svg?raw";
import italic from "../icons/bi/type-italic.svg?raw";
import heading from "../icons/bi/type-h2.svg?raw";
import quote from "../icons/bi/quote.svg?raw";
import unorderedList from "../icons/bi/list-ul.svg?raw";
import orderedList from "../icons/bi/list-ol.svg?raw";
import link from "../icons/bi/link-45deg.svg?raw";
import code from "../icons/bi/code.svg?raw";

const button = (name, action, icon, title) => ({ name, action, icon, title });

export default class extends Controller {
    static targets = ["textarea"];

    connect() {
        const label = this.textareaTarget.labels[0];

        this.editor = new EasyMDE({
            element: this.textareaTarget,
            autoDownloadFontAwesome: false,
            autoRefresh: { delay: 200 },
            minHeight: "6rem",
            shortcuts: { togglePreview: null, toggleSideBySide: null, toggleFullScreen: null },
            spellChecker: false,
            status: false,
            toolbar: [
                button("bold", EasyMDE.toggleBold, bold, "Bold"),
                button("italic", EasyMDE.toggleItalic, italic, "Italic"),
                button("heading", EasyMDE.toggleHeadingSmaller, heading, "Heading"),
                "|",
                button(
                    "unordered-list",
                    EasyMDE.toggleUnorderedList,
                    unorderedList,
                    "Bulleted list",
                ),
                button("ordered-list", EasyMDE.toggleOrderedList, orderedList, "Numbered list"),
                button("quote", EasyMDE.toggleBlockquote, quote, "Quote"),
                "|",
                button("link", EasyMDE.drawLink, link, "Link"),
                button("code", EasyMDE.toggleCodeBlock, code, "Code"),
            ],
        });

        const { codemirror } = this.editor;
        codemirror.setOption("extraKeys", {
            ...codemirror.getOption("extraKeys"),
            Tab: false,
            "Shift-Tab": false,
        });
        codemirror.getInputField().setAttribute("aria-label", label?.textContent.trim() ?? "Text");
        codemirror.on("blur", () => this.updateValue());
        this.focus = () => codemirror.focus();
        this.label = label;
        this.label?.addEventListener("click", this.focus);
    }

    disconnect() {
        this.label?.removeEventListener("click", this.focus);
        this.editor.toTextArea();
        this.editor.cleanup();
    }

    updateValue() {
        this.textareaTarget.value = this.editor.value();
        this.textareaTarget.dispatchEvent(new Event("change", { bubbles: true }));
    }
}
