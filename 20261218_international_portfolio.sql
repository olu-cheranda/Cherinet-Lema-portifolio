ALTER TABLE projects
  ADD COLUMN challenge TEXT NULL AFTER summary,
  ADD COLUMN result TEXT NULL AFTER site_analysis,
  ADD COLUMN role VARCHAR(150) NULL AFTER result,
  ADD COLUMN timeline VARCHAR(100) NULL AFTER role,
  ADD COLUMN deliverables VARCHAR(255) NULL AFTER timeline;
