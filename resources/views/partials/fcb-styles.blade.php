<style>
    @keyframes fcbSlideRight {
        from { transform: translateX(30px); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes fcbSlideLeft {
        from { transform: translateX(-30px); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes fcbPopIn {
        0% { opacity: 0; transform: scale(0.4); }
        100% { opacity: 1; transform: scale(1); }
    }
    @keyframes fcbPopOut {
        100% { opacity: 0; transform: scale(0.4); }
    }
    @keyframes fcbDotBounce {
        0%, 60%, 100% { transform: translateY(0); }
        30% { transform: translateY(-4px); }
    }
    .fcb-typing-dot { animation: fcbDotBounce 1.2s ease-in-out infinite; display: inline-block; }
    .fcb-typing-dot:nth-child(2) { animation-delay: 0.15s; }
    .fcb-typing-dot:nth-child(3) { animation-delay: 0.3s; }
    .fcb-pop-enter { animation: fcbPopIn 0.18s cubic-bezier(0.22, 1, 0.36, 1) both; }
    .fcb-pop-leave { animation: fcbPopOut 0.1s ease-in both; }
    #fcb-message-center { z-index: 200 !important; }
    #fcb-message-center > .fi-modal-close-overlay { z-index: 200 !important; }
    #fcb-message-center > .fi-modal-window-ctn { z-index: 201 !important; }
    #fcb-message-center .fi-modal-content { overflow: hidden; }
    #fcb-message-center .fi-modal-close-btn { top: 1.625rem; border-radius: 0.5rem; }
    #fcb-message-center .fi-modal-close-btn:hover { background: rgb(243 244 246); }
    @media (prefers-color-scheme: dark) { #fcb-message-center .fi-modal-close-btn:hover { background: rgb(31 41 55); } }
    .fcb-md-code { padding: 0.1em 0.35em; border-radius: 0.25rem; font-size: 0.8em; font-family: ui-monospace, monospace; background: rgba(0,0,0,0.06); }
    .fcb-md-codeblock { padding: 0.5em 0.75em; border-radius: 0.375rem; font-size: 0.8em; font-family: ui-monospace, monospace; background: rgba(0,0,0,0.06); overflow-x: auto; margin: 0.25em 0; white-space: pre; }
    @media (prefers-color-scheme: dark) { .fcb-md-code, .fcb-md-codeblock { background: rgba(255,255,255,0.1); } }
    .fcb-md-list { list-style: disc; padding-left: 1.25em; margin: 0.25em 0; }
    .fcb-emoji-only { font-size: 2.5rem; line-height: 1.2; }
    .fcb-emoji-input-picker emoji-picker { --num-columns: 8; --emoji-size: 1.2rem; --border-radius: 0.75rem; --background: var(--color-white, #fff); }
    @media (prefers-color-scheme: dark) { .fcb-emoji-input-picker emoji-picker { --background: rgb(17 24 39); --border-color: rgb(55 65 81); --indicator-color: rgb(99 102 241); --input-border-color: rgb(75 85 99); --input-font-color: rgb(209 213 219); --category-font-color: rgb(156 163 175); } }
</style>
