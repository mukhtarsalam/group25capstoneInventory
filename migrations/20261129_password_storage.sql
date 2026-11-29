-- Review against a backup of the deployed schema before applying.
ALTER TABLE users MODIFY password VARCHAR(255) NOT NULL;
