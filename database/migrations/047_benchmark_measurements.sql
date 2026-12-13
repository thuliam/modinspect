-- LS-103: raw benchmark measurements, a sibling of product_benchmark_scores kept deliberately separate.
-- product_benchmark_scores holds editorial 0-100 scores (one fixed scale); this table holds RAW measured values
-- (Cinebench R23 points, 3DMark marks, PassMark, Geekbench, etc.). Each row carries its own suite, metric, unit and
-- direction, so values from different suites/presets are NEVER mixed onto a common scale.
-- Reference information only: nothing here is ever read by the price engine. Every row must name its source, URL,
-- licence and dates (a row without rights information is refused by the importer). Idempotent: a
-- product/source/suite/metric/config tuple is updated in place, never duplicated.
-- Additive: creates one new table, touches nothing that already works.
CREATE TABLE IF NOT EXISTS product_benchmark_measurements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL,
  source_key VARCHAR(40) NOT NULL,
  suite_key VARCHAR(40) NOT NULL,
  metric_key VARCHAR(40) NOT NULL,
  raw_value DECIMAL(12,2) NOT NULL,
  unit VARCHAR(40) NOT NULL,
  higher_is_better TINYINT(1) NOT NULL DEFAULT 1,
  test_config VARCHAR(160) NOT NULL DEFAULT '',
  scale_note VARCHAR(120) NOT NULL,
  source_name VARCHAR(80) NOT NULL,
  source_url VARCHAR(500) NOT NULL,
  license_note VARCHAR(80) NOT NULL,
  sponsor_name VARCHAR(80) NULL,
  tested_on DATE NULL,
  source_updated_on DATE NULL,
  retrieved_on DATE NOT NULL,
  imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_bench_meas (product_id, source_key, suite_key, metric_key, test_config),
  INDEX idx_bench_meas_product (product_id),
  INDEX idx_bench_meas_suite (suite_key, metric_key),
  CONSTRAINT fk_bench_meas_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;
