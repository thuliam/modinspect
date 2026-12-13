# ส่งตรวจ QA — สปรินต์ FPS และรูปสินค้า,2026-12-13

ทำบน `studio` ในโฟลเดอร์หลัก ส่งมอบไฟล์อ้างอิงและ dry-run เท่านั้น ไม่มี apply, push, เปิดบริการเสียเงิน หรือแก้ application logic เดิม

| สิ่งส่งมอบ | ผลตรวจ |
|---|---|
| [FPS CSV รวม](out/fps.csv) |123แถวพร้อม importer,123 valid/0 refused, apply=false;6รุ่นสินค้า,116GPU/7CPU,120Cyberpunk/3CS2|
| [ดัชนีหลักฐานรายแถว](out/fps_provenance_index.json) |1476ช่องตรงต้นทางทุกช่อง,123 identities ไม่ซ้ำ,540 hash references ตรง; BOM/header/ข้อมูล CSV เดิมครบ|
| [รูปที่พร้อมใช้ล่าสุด](out/current_images.json) |18ไฟล์/16รุ่นจาก6 CSV เดิม;21ไฟล์จริงรวม candidate,3600 parked,2060และRX580 pending;4060ที่ถูกถอนสิทธิ์ excluded|
| [ตรวจ YAML ต้นทาง](UPSTREAM_RESEARCH.md) |110โปรไฟล์เทียบ9ไฟล์ pinned,5418จุดตรงกัน; parent ตรวจ hash/body9ไฟล์,110บรรทัด run และ4042 scalar เพิ่มเติม|
| [บัญชี staging ทุกแพ็กเกจ](out/corpus_census.json) |300 parsed records:245 valid/4 refused/51 parked;ทุกบล็อกมี source/license/retrieved/evidence;25บล็อกเก่าที่ไม่ทราบ source/test date คง parked|

รูปโหลดผ่าน CSV เดิม6แพ็กเกจ:11+3+1+1+1+1=18แถว ไม่มีรุ่นซ้ำข้ามแพ็กเกจและสูงสุด2รูปต่อรุ่น ไฟล์รวม `image_review_index.csv` เป็นดัชนีตรวจทานเท่านั้น: CLI เดิมลบส่วนเส้นทาง `..` จึงปฏิเสธ combined input16แถว แม้ exit0 ผลครั้งนั้นถูกเก็บไว้ ไม่มีการแก้โค้ดหรือ symlink เพื่อข้ามข้อจำกัด Snapshot123-v1 เดิมเก็บ16รูป; `current_images.json` เพิ่ม RX6600XT และ5700X ภายหลังโดยคง snapshot เดิม

สิ่งที่ต้องอ่านประกอบก่อนเจ้าของสั่ง import:

- ตัวเลขเป็นผลวัดที่ผู้เผยแพร่รายงาน ยังไม่ได้รันทดสอบฮาร์ดแวร์หรือคำนวณ raw frames ใหม่
- 41โปรไฟล์ที่เขียน Native อิงตาราง/default ของ publisher; YAML ไม่ระบุ upscaling โดยตรง รายชื่อและบรรทัดครบใน upstream audit จึงไม่มีหลักฐานใหม่ยืนยันสวิตช์ native-render ของ41แถวนั้น
- 13แถววิดีโอไม่ทราบวันทดสอบจริง เก็บวันเผยแพร่แยก; RT?/PBO/OC/OS/upscaler/patch/เส้นทางต่างกัน ไม่รวมเป็นอันดับเปรียบเทียบข้ามระบบ
- คงค่า22.28FPS ตามต้นทาง พร้อม timing-precision warning; ไม่มีการแทนด้วยผลหาร1431/64.2
- รูปที่ไม่มี exact catalog/variant evidence ไม่เข้าชุด approved; source/author/deed/date/hash/GPS review อยู่ในแต่ละแพ็กเกจ ไม่มีรูปเผยแพร่ลง public
- PRODUCT CSV อ้างรุ่นที่มีอยู่แล้ว; catalog dry-run บล็อก UPDATE ตามเดิม ไม่ได้อนุญาต allowUpdates
- 100 editorial score cells เดิมเป็น reference pointers; raw benchmark คงแยกสเกลและไม่เข้าสู่ price engine

Code baseline ที่รันจริงใน0652d0c: PHP syntax, parser fixtures, Commons rules, game_fps_test เฉพาะ modinspect_test พร้อม rollback ตามเจ้าของอนุญาต และ Phase0 regression ผ่านทั้งหมด หลังจากนั้นเป็นข้อมูลล้วน ใช้ actual parser/importer dry-runs และ audit ตามข้อมูลที่เพิ่ม ไม่อ้างว่ารัน full suite ใหม่

คำสั่งและผลอยู่ใน [VALIDATION](VALIDATION.md) และ log ของแพ็กเกจต้นทาง Snapshotฐานข้อมูล7ตารางก่อน–หลังตรงกันและใช้ transaction read-only; countเท่ากันอย่างเดียวไม่ใช่ข้อพิสูจน์ว่าไม่มี same-count updates จึงอ้างอิงเส้นทางโค้ดและคำสั่งที่ไม่มี apply ร่วมด้วย

Commit เฉพาะ path สปรินต์กับ docs/PROJECT_STATUS.md ไม่ใช้ git add -A ไม่แตะ tests/run.php, BenchmarkMeasurementImport/CLI/test และ perf_measurements ที่เป็นงานอื่น รวมถึง untrackedเก่า ไม่สร้าง branch/worktree และไม่ push รายงานนี้เตรียมไว้ให้ orchestrator291b7d/เจ้าของตรวจ QA ก่อนการกระทำขั้นถัดไป ไม่ใช่หลักฐานว่าส่งข้อความข้ามแอปแล้ว
