-- LS-105 reference-data review gate: imported game FPS rows must be approved by a human before they
-- appear on public product pages. Additive. Existing rows take the DEFAULT 'pending', so anything
-- loaded before this migration (e.g. the 2026-12 perf-fixtures import) is pulled off public until a
-- moderator approves it at /admin/game-fps. The public read (Product::gameFps) filters status='approved';
-- the CLI/bulk importer inserts 'pending'; a moderator's manual add is stored 'approved'.
-- Reference information only, never a price input.
ALTER TABLE game_fps_results
  ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'pending' AFTER imported_at,
  ADD INDEX idx_game_fps_status (status);
