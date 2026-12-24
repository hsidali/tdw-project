# 12: Documents

**What to build:** A holder attaches optional documents to a project, each with a document type, downloads them, and removes a wrong upload before submission. After submission, only decision documents (evaluation report, decision letter) can still be added, and nothing can be removed.

**Blocked by:** 09

**Status:** ready-for-agent

- [x] The schema has project documents (project, document type, original name, stored name, file type, size, who uploaded it and when, logical deletion columns)
- [x] Accepted formats are PDF, DOCX, XLSX, JPG and PNG up to 10 MB, checked on the real file contents rather than the extension; anything else is refused with a clear message
- [x] Files are stored under a random name in a folder outside direct web access (it sits under `htdocs` without a `.htaccess`: every folder has an `index.php` that stops Apache from listing it, and no page shows the random names), and downloaded only through an action that checks the access policy (the holder, their institution's manager, ministry users, admin, superadmin)
- [x] Before submission the holder can remove a document; removal is logical and audit-logged
- [x] After submission, only "evaluation report" and "decision letter" can be uploaded, and removal is refused
- [x] Tests (using the temporary upload folder) cover the type check on a renamed file, the size limit, download refused to another holder, removal before and after submission, and the decision-document exception
