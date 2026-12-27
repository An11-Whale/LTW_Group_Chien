<style>
        * { box-sizing:border-box }
        body { margin:0 }
        header { justify-content:space-between; background:white; border-bottom:1px solid }
        header, header form { display:flex; align-items:center; gap:12px; flex-wrap:wrap }
        main { padding:0 16px }
        .grid { display:flex; flex-wrap:wrap; align-items:flex-start }
        .card { background:white; min-width:0; max-width:100% }
        .card h2, .card h3 { margin-top:0 }
        .side li { margin:6px 0 }
        .side form { margin-top:16px; padding-top:8px; border-top:1px solid #dde3e0 }
        label { display:block; font-weight:600 }
        input, select, textarea { width:100%; max-width:100%; border-radius:8px; font:inherit }
        button, .btn { display:inline-block; margin-top:12px; border:0; border-radius:8px; color:white; text-decoration:none; cursor:pointer }
        .error { color:#a22236; margin-block:6px }
        .notice { background:#e6f4ea; padding:12px; border-radius:8px }
        .tag { font-size:13px }
        header { overflow-wrap:anywhere }
        button:disabled { background:#526b61; cursor:not-allowed }
        :focus-visible { outline:3px solid #197cb6; outline-offset:2px }
        body { background:#f4f7f7; color:#162e30; font:15px/1.5 "Segoe UI", system-ui, sans-serif }
        header { padding:14px max(calc((100vw - 1100px)/2),4%); border-color:#e0e8e6 }
        header form span { max-width:100% }
        header form, small, .empty { color:#52696b; font-size:14px }
        header form button { margin:0 }
        .brand { display:flex; align-items:center; gap:12px; color:#162e30; font-size:17px; font-weight:700; text-decoration:none }
        .brand span { color:#a8b8b5; font-weight:400 }
        main { max-width:1132px; margin:30px auto 60px }
        .line, .row, .tools { display:flex; align-items:center; gap:10px; flex-wrap:wrap }
        .line { justify-content:space-between }
        .heading { margin:0 0 22px }
        h1 { font-size:clamp(24px,3vw,31px); line-height:1.2; margin:6px 0; letter-spacing:-.7px }
        h3 { font-size:18px; margin-bottom:10px }
        .eyebrow { color:#116657; font-size:12px; letter-spacing:1.5px; font-weight:bold; text-transform:uppercase }
        .card, dialog { padding:24px; border:1px solid #dee7e5; border-radius:16px; box-shadow:0 3px 8px #164a3a05; overflow-wrap:anywhere }
        .card > :first-child { margin-top:0 }
        .grid { gap:20px }
        .content { flex:3 1 510px }
        .side { flex:1 1 265px }
        .side ul { padding:0; list-style:none }
        .side li::before { content:'▱'; margin-right:10px; font-size:18px; color:#15765f }
        button,.btn { font:600 14px/1.4 "Segoe UI",system-ui,sans-serif; background:#116657; padding:11px 16px }
        a { color:#106552; text-underline-offset:3px }
        .line button,.line .btn { margin:0 }
        button.light, .symbol, .tag { color:#115d51; background:#e8f4ef; padding:9px 13px }
        button:hover,.btn:hover { background:#0c5146; color:white }
        .tag { padding:4px 9px; font-weight:600; border-radius:6px; overflow-wrap:anywhere }
        .warn { color:#884a0d; background:#fff2d9 }
        .danger { background:#9d3029 }
        .search input, .grow { flex:1; min-width:120px }
        .section { margin-top:20px; padding:12px 0 }
        .row { padding:16px 0; border-top:1px solid #e1ebe8 }
        .row .name { font-size:16px; font-weight:600; text-decoration:none; color:#1a3937 }
        .row .name:hover { text-decoration:underline }
        .symbol { font-weight:700; border-radius:9px; font-size:18px }
        .empty { border:1px dashed #c4d7d3; border-radius:12px; text-align:center; padding:45px 12px }
        .pair { display:grid; grid-template-columns:1fr 1fr; gap:12px }
        .pair > div { min-width:0 }
        .pair label { margin-top:0 }
        label { font-size:14px; margin:16px 0 7px }
        input,textarea,select { color:inherit; border:1px solid #cbd9d5; padding:10px 11px; background:white; font-size:15px; min-width:0 }
        textarea { resize:vertical; line-height:1.65 }
        .tools { padding:5px; gap:3px; background:#f5f8f7; border:1px solid #cbd9d5; border-radius:8px 8px 0 0 }
        .tools button { font-size:13px; color:#25534c; padding:6px 9px; background:transparent; margin:0 }
        .tools button:hover { background:#dfede9 }
        #content { border-radius:0 0 8px 8px; border-top:0; padding:14px }
        .actions, .history { justify-content:flex-start; margin-top:16px }
        .sources,.history,details { margin-top:20px; padding-top:16px; border-top:1px solid #dde7e4 }
        .sources h3 { margin:0 0 8px }
        #file { margin-top:9px; font-size:13px }
        #feedback { margin-top:8px; color:#165b50 }
        .check { display:flex; gap:8px; font-weight:400; cursor:pointer }
        .check input { flex:none; width:17px; height:17px; margin:2px 0; accent-color:#116657 }
        #versions { max-height:180px; overflow:auto }
        summary { cursor:pointer; color:#116657; font-weight:600; margin-bottom:10px }
        .reading, dialog { width:min(100%,880px); padding:30px; margin:auto; color:inherit }
        dialog::backdrop { background:#112e3066 }
        #rendered { margin:20px 0 }
        .history a { padding:3px 10px; border-radius:6px }
        [aria-current] { color:white; background:#116657; text-decoration:none }
        .prose { font-size:16px; line-height:1.7; margin:24px 0; overflow:auto }
        .prose table { width:100%; border-collapse:collapse; margin:16px 0; text-align:left }
        .prose th,.prose td { padding:9px 12px; border:1px solid #d5e3e0 }
        .prose th,blockquote,pre { background:#f1f7f5 }
        blockquote,pre { margin:16px 0; padding:10px 18px; border-left:3px solid #228c75; white-space:pre-wrap; overflow-wrap:anywhere }
        blockquote p { margin:0 }
        @media (max-width:640px) {
            .side, .content { flex-basis:100% }
            header { gap:6px; padding:10px 16px }
            header form { max-width:100%; width:100%; justify-content:space-between }
            main { margin:18px auto }
            .card, dialog { padding:16px }
            .row { gap:7px }
            .symbol { display:none }
            .pair { grid-template-columns:1fr }
            .actions button { width:100% }
        }
    </style>
