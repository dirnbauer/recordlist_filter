CREATE TABLE tx_testdatefields_record (
	categories int(11) DEFAULT '0' NOT NULL,
	groups_mm int(11) DEFAULT '0' NOT NULL,
	title varchar(255) DEFAULT '' NOT NULL,
	restricted varchar(255) DEFAULT '' NOT NULL,
	in_palette varchar(255) DEFAULT '' NOT NULL,
	not_in_type varchar(255) DEFAULT '' NOT NULL,
	inputdatetime_1 int(11) DEFAULT '0' NOT NULL,
	inputdatetime_2 date,
	inputdatetime_3 int(11) DEFAULT '0' NOT NULL,
	inputdatetime_4 datetime,
	inputdatetime_5 int(11) DEFAULT '0' NOT NULL,
	inputdatetime_6 int(11) DEFAULT '0' NOT NULL,
	inputdatetime_12 time,
	inputdatetime_13 time
);

CREATE TABLE tx_testdatefields_record_groups_mm (
	uid_local int(11) DEFAULT '0' NOT NULL,
	uid_foreign int(11) DEFAULT '0' NOT NULL,
	sorting int(11) DEFAULT '0' NOT NULL,
	sorting_foreign int(11) DEFAULT '0' NOT NULL,
	fieldname varchar(255) DEFAULT '' NOT NULL,

	KEY uid_local (uid_local),
	KEY uid_foreign (uid_foreign)
);
