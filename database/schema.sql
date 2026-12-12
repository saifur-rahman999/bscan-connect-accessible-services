CREATE TABLE organizations (
 id INTEGER PRIMARY KEY, name VARCHAR(200) NOT NULL, name_bn VARCHAR(200), archived_at DATETIME
);
CREATE TABLE places (
 id INTEGER PRIMARY KEY, organization_id INTEGER NOT NULL REFERENCES organizations(id),
 name VARCHAR(200) NOT NULL, name_bn VARCHAR(200), area VARCHAR(160) NOT NULL, address VARCHAR(400) NOT NULL, landmark VARCHAR(400), entrance VARCHAR(400), map_query VARCHAR(400), map_embed VARCHAR(2048), archived_at DATETIME,
 consent INTEGER NOT NULL DEFAULT 0 CHECK (consent IN (0,1)), UNIQUE(id,organization_id)
);
CREATE TABLE services (
 id INTEGER PRIMARY KEY, organization_id INTEGER NOT NULL REFERENCES organizations(id),
 title VARCHAR(200) NOT NULL, title_bn VARCHAR(200), category VARCHAR(32) NOT NULL, subcategory VARCHAR(32),
 details TEXT NOT NULL, details_bn TEXT, archived_at DATETIME, UNIQUE(id,organization_id)
);
CREATE TABLE offerings (
 id INTEGER PRIMARY KEY, organization_id INTEGER NOT NULL, place_id INTEGER NOT NULL, service_id INTEGER NOT NULL,
 hours VARCHAR(200) NOT NULL, contact VARCHAR(200) NOT NULL, fee VARCHAR(160), booking TEXT, eligibility TEXT, active INTEGER NOT NULL DEFAULT 0 CHECK(active IN (0,1)),
 FOREIGN KEY(place_id,organization_id) REFERENCES places(id,organization_id),
 FOREIGN KEY(service_id,organization_id) REFERENCES services(id,organization_id),
 UNIQUE(place_id,service_id), UNIQUE(id,place_id)
);
CREATE TABLE assessments (
 id INTEGER PRIMARY KEY, place_id INTEGER NOT NULL REFERENCES places(id), method VARCHAR(12) NOT NULL CHECK(method IN ('form','visit')),
 assessed DATE NOT NULL, expires DATE NOT NULL,
 half_stars INTEGER CHECK(half_stars IN (6,7,8,9,10)), reviewer VARCHAR(150) NOT NULL,
 rationale TEXT NOT NULL, rubric_version VARCHAR(100) NOT NULL, UNIQUE(id,place_id), CHECK(expires>=assessed)
);
CREATE TABLE findings (
 assessment_id INTEGER NOT NULL, place_id INTEGER NOT NULL, offering_id INTEGER NOT NULL,
 feature VARCHAR(40) NOT NULL, state VARCHAR(16) NOT NULL CHECK(state IN ('available','unavailable','conditional','unknown','na')),
 note TEXT NOT NULL, PRIMARY KEY(assessment_id,offering_id,feature),
 FOREIGN KEY(assessment_id,place_id) REFERENCES assessments(id,place_id),
 FOREIGN KEY(offering_id,place_id) REFERENCES offerings(id,place_id)
);
CREATE TABLE approved_assessments (
 place_id INTEGER PRIMARY KEY, assessment_id INTEGER NOT NULL,
 FOREIGN KEY(assessment_id,place_id) REFERENCES assessments(id,place_id)
);
CREATE VIEW public_offerings AS
 SELECT o.id,o.hours,o.contact,o.fee,o.booking,o.eligibility,s.title,s.title_bn,s.category,s.subcategory,s.details,s.details_bn,p.name AS branch,p.name_bn AS branch_bn,p.area,p.address,p.landmark,p.entrance,p.map_query,p.map_embed,
 g.name AS provider,g.name_bn AS provider_bn,a.id AS assessment_id,a.method,a.assessed,a.half_stars
 FROM offerings o JOIN places p ON p.id=o.place_id JOIN organizations g ON g.id=o.organization_id
 JOIN services s ON s.id=o.service_id LEFT JOIN approved_assessments current_a ON current_a.place_id=p.id
 LEFT JOIN assessments a ON a.id=current_a.assessment_id AND CURRENT_DATE BETWEEN a.assessed AND a.expires
 WHERE o.active=1 AND p.consent=1 AND g.archived_at IS NULL AND s.archived_at IS NULL AND p.archived_at IS NULL;
