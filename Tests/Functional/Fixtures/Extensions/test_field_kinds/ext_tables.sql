CREATE TABLE tx_testfieldkinds_record (
	title varchar(255) DEFAULT '' NOT NULL,
	single_flag tinyint(4) DEFAULT '0' NOT NULL,
	inverted_flag tinyint(4) DEFAULT '0' NOT NULL,
	labelled_flag tinyint(4) DEFAULT '0' NOT NULL,
	flags int(11) DEFAULT '0' NOT NULL,
	colors varchar(255) DEFAULT '' NOT NULL,
	size varchar(30) DEFAULT '' NOT NULL,
	category_list varchar(255) DEFAULT '' NOT NULL,
	tint varchar(255) DEFAULT '' NOT NULL,
	layout int(11) DEFAULT '0' NOT NULL,
	nation varchar(2) DEFAULT '' NOT NULL,
	ident varchar(36) DEFAULT '' NOT NULL,
	folder_single varchar(255) DEFAULT '' NOT NULL,
	folder_list varchar(255) DEFAULT '' NOT NULL,
	amount int(11) DEFAULT '0' NOT NULL,
	amount_nullable int(11) DEFAULT NULL,
	children int(11) DEFAULT '0' NOT NULL,
	refs int(11) DEFAULT '0' NOT NULL,
	other_refs int(11) DEFAULT '0' NOT NULL,
	images int(11) DEFAULT '0' NOT NULL,
	image_single int(11) DEFAULT '0' NOT NULL,
	linked int(11) DEFAULT '0' NOT NULL,
	tree_list varchar(255) DEFAULT '' NOT NULL,
	code_single varchar(255) DEFAULT '' NOT NULL,
	code_multi varchar(255) DEFAULT '' NOT NULL,
	code_mixed varchar(255) DEFAULT '' NOT NULL,
	code_number int(11) DEFAULT '0' NOT NULL,
	owners varchar(255) DEFAULT '' NOT NULL,
	owners_mm int(11) DEFAULT '0' NOT NULL,
	any_table varchar(255) DEFAULT '' NOT NULL
);

CREATE TABLE tx_testfieldkinds_owners_mm (
	uid_local int(11) DEFAULT '0' NOT NULL,
	uid_foreign int(11) DEFAULT '0' NOT NULL,
	tablenames varchar(255) DEFAULT '' NOT NULL,
	fieldname varchar(255) DEFAULT '' NOT NULL,
	sorting int(11) DEFAULT '0' NOT NULL,
	sorting_foreign int(11) DEFAULT '0' NOT NULL,

	KEY uid_local (uid_local),
	KEY uid_foreign (uid_foreign)
);

CREATE TABLE tx_testfieldkinds_child (
	title varchar(255) DEFAULT '' NOT NULL,
	parent int(11) DEFAULT '0' NOT NULL,
	partner int(11) DEFAULT '0' NOT NULL
);

CREATE TABLE tx_testfieldkinds_ref (
	uid_foreign int(11) DEFAULT '0' NOT NULL,
	tablenames varchar(255) DEFAULT '' NOT NULL,
	fieldname varchar(255) DEFAULT '' NOT NULL
);
