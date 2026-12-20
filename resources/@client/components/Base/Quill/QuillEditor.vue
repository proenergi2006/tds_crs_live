<script setup lang="ts">
import "quill/dist/quill.snow.css";
import Quill from "quill";
import { onBeforeUnmount, onMounted, ref, watch } from "vue";

const props = withDefaults(defineProps<{ modelValue: string; disabled?: boolean }>(), { disabled: false });

const emit = defineEmits<{ (e: "update:modelValue", value: string): void }>();

const toolbarRef = ref<HTMLDivElement>();
const editorRef = ref<HTMLDivElement>();
let quill: Quill | null = null;
let lastEmitted = "";

const looksLikeHtml = (value: string) => /<\/?[a-z][a-z0-9]*\b[^<>]*>/i.test(value);

const setContent = (value: string) => {
  if (!quill) return;

  if (value === "") {
    quill.setText("", "silent");
  } else if (looksLikeHtml(value)) {
    quill.clipboard.dangerouslyPasteHTML(value, "silent");
  } else {
    quill.setText(value, "silent");
  }

  quill.history.clear();
};

const readContent = () => {
  if (!quill) return "";

  const isEmpty = quill.getText().trim() === "" && quill.getContents().ops.every((op) => typeof op.insert === "string");

  return isEmpty ? "" : quill.getSemanticHTML();
};

onMounted(() => {
  if (!toolbarRef.value || !editorRef.value) return;

  quill = new Quill(editorRef.value, {
    theme: "snow",
    formats: ["bold", "italic", "underline", "strike", "link", "list"],
    modules: {
      toolbar: {
        container: toolbarRef.value,
        handlers: {
          undo() {
            quill?.history.undo();
          },
          redo() {
            quill?.history.redo();
          },
        },
      },
    },
  });

  setContent(props.modelValue);
  lastEmitted = props.modelValue;
  quill.enable(!props.disabled);

  quill.on("text-change", (_delta, _old, source) => {
    if (source !== "user") return;

    lastEmitted = readContent();
    emit("update:modelValue", lastEmitted);
  });
});

watch(
  () => props.modelValue,
  (value) => {
    if (value === lastEmitted) return;

    lastEmitted = value;
    setContent(value);
  },
);

watch(
  () => props.disabled,
  (value) => quill?.enable(!value),
);

onBeforeUnmount(() => {
  quill = null;
});
</script>

<template>
  <div class="quill-editor">
    <div ref="toolbarRef" class="ql-toolbar ql-snow">
      <span class="ql-formats">
        <button type="button" class="ql-bold" title="Tebal"></button>
        <button type="button" class="ql-italic" title="Miring"></button>
      </span>
      <span class="ql-formats">
        <button type="button" class="ql-list" value="bullet" title="Daftar butir"></button>
        <button type="button" class="ql-list" value="ordered" title="Daftar bernomor"></button>
      </span>
      <span class="ql-formats">
        <button type="button" class="ql-undo" title="Urungkan">&#x21B6;</button>
        <button type="button" class="ql-redo" title="Ulangi">&#x21B7;</button>
      </span>
    </div>
    <div ref="editorRef"></div>
  </div>
</template>

<style>
.quill-editor {
  border-radius: theme("borderRadius.md");
  transition: box-shadow var(--motion-duration-fast) var(--motion-ease-out);
}

.quill-editor:focus-within {
  box-shadow: var(--shadow-focus);
}

.quill-editor:focus-within .ql-toolbar.ql-snow,
.quill-editor:focus-within .ql-container.ql-snow {
  border-color: rgb(var(--c-focus) / 0.55);
}

.quill-editor .ql-toolbar.ql-snow,
.quill-editor .ql-container.ql-snow {
  font-family: inherit;
  border-color: theme("colors.line.input");
  background-color: theme("colors.surface");
  transition: border-color var(--motion-duration-fast) var(--motion-ease-out);
}

.quill-editor .ql-toolbar.ql-snow {
  border-top-left-radius: theme("borderRadius.md");
  border-top-right-radius: theme("borderRadius.md");
  background-color: theme("colors.subtle");
}

.quill-editor .ql-container.ql-snow {
  border-bottom-left-radius: theme("borderRadius.md");
  border-bottom-right-radius: theme("borderRadius.md");
}

.quill-editor .ql-container {
  font-size: theme("fontSize.sm");
}

.quill-editor .ql-editor {
  font-weight: 400;
  line-height: 1.5;
  color: theme("colors.ink.DEFAULT");
}

.quill-editor .ql-editor.ql-blank::before {
  font-style: normal;
  color: theme("colors.ink.tertiary");
}

@media (prefers-reduced-motion: reduce) {
  .quill-editor,
  .quill-editor .ql-toolbar.ql-snow,
  .quill-editor .ql-container.ql-snow {
    transition: none;
  }
}
</style>
