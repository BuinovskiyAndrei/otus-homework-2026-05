CREATE TABLE books
(
    id           SERIAL PRIMARY KEY,
    title        VARCHAR(255) NOT NULL,
    isbn         VARCHAR(20) UNIQUE,
    published_at DATE,
    created_at   TIMESTAMPTZ NOT NULL DEFAULT NOW()
);