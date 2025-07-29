
-- Table structure for table `nodes`
--

CREATE TABLE `nodes` (
  `id` int NOT NULL,
  `type` varchar(50) DEFAULT NULL,
  `data` json DEFAULT NULL,
  `parent_id` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `node_relationships`
--

CREATE TABLE `node_relationships` (
  `id` int NOT NULL,
  `from_node_id` int DEFAULT NULL,
  `to_node_id` int DEFAULT NULL,
  `relation_type` varchar(50) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;



CREATE TABLE `user` (
  `UserId` varchar(225) NOT NULL,
  `CompanyId` varchar(225) DEFAULT NULL,
  `UserType` varchar(30) NOT NULL,
  `Name` varchar(100) NOT NULL,
  `Surname` varchar(50) NOT NULL,
  `Email` varchar(500) NOT NULL,
  `PhoneNumber` varchar(225) DEFAULT NULL,
  `Password` varchar(100) NOT NULL,
  `Dp` text,
  `CreateDate` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `CreateUserId` varchar(225) NOT NULL,
  `ModifyDate` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ModifyUserId` varchar(225) NOT NULL,
  `StatusId` int NOT NULL,
  `UserToken` varchar(600) DEFAULT NULL,
  `AddressLineHome` text,
  `AddressUrlHome` text,
  `AddressLineWork` text,
  `AddressUrlWork` text
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`UserId`, `CompanyId`, `UserType`, `Name`, `Surname`, `Email`, `PhoneNumber`, `Password`, `Dp`, `CreateDate`, `CreateUserId`, `ModifyDate`, `ModifyUserId`, `StatusId`, `UserToken`, `AddressLineHome`, `AddressUrlHome`, `AddressLineWork`, `AddressUrlWork`) VALUES
('59f533b9-dcef-11ed-b285-ac1f6be20cd4', 'f012a111-0476-11eb-bac2-c2cf57e9c3fe', 'Admin', 'administration account', '', 'admin@rbttacesd.co.za', '0414513701', 'admin@rbttacesd.co.za', 'https://gtrent.tybo.co.za/api//api/upload/uploads/1674620509magicpattern-KfFmwa7m5VQ-unsplash.jpg', '2023-04-17 09:13:23', 'add-by-admin', '2023-04-17 09:13:23', 'add-by-admin', 1, 'ad60dcd539b80f5c4cde631835c45224', '', '', '', 'info@trentcompressors.com'),
('74fcfd49-726a-11ee-869d-ac1f6b69cffc', 'f012a111-0476-11eb-bac2-c2cf57e9c3fe', 'Admin', 'Sanele Mthembu', '', 'reception@south32esdcentre.co.za', '', 'reception@south32esdcentre.co.za', 'https://gtrent.tybo.co.za/api//api/upload/uploads/1674620509magicpattern-KfFmwa7m5VQ-unsplash.jpg', '2023-10-24 14:40:04', 'add-by-admin', '2023-10-24 14:40:04', 'add-by-admin', 1, 'b999b44360fbfd872e1f98052389427c', '', '', '', ''),
('84ff073b-726a-11ee-869d-ac1f6b69cffc', 'f012a111-0476-11eb-bac2-c2cf57e9c3fe', 'Admin', 'Nomqhenyo  Biyela', '', 'coordinator@south32esdcentre.co.za', '', 'coordinator@south32esdcentre.co.za', 'https://gtrent.tybo.co.za/api//api/upload/uploads/1674620509magicpattern-KfFmwa7m5VQ-unsplash.jpg', '2023-10-24 14:40:31', 'add-by-admin', '2023-12-12 11:22:23', 'add-by-admin', 1, '8267dc273c3214145d2475b326d55158', '', '', '', ''),
('a5181c5e-726a-11ee-869d-ac1f6b69cffc', 'f012a111-0476-11eb-bac2-c2cf57e9c3fe', 'Admin', 'Marius Wilken', '', 'advisor1@south32esdcentre.co.za', '', 'advisor1@south32esdcentre.co.za', 'https://gtrent.tybo.co.za/api//api/upload/uploads/1674620509magicpattern-KfFmwa7m5VQ-unsplash.jpg', '2023-10-24 14:41:25', 'add-by-admin', '2023-10-24 14:41:25', 'add-by-admin', 1, '23f05ed34d039b333dcb738cdfd2a409', '', '', '', ''),
('b20fe236-726a-11ee-869d-ac1f6b69cffc', 'f012a111-0476-11eb-bac2-c2cf57e9c3fe', 'Admin', 'Celamandla Buthelezi', '', 'advisor2@south32esdcentre.co.za', '', 'advisor2@south32esdcentre.co.za', 'https://gtrent.tybo.co.za/api//api/upload/uploads/1674620509magicpattern-KfFmwa7m5VQ-unsplash.jpg', '2023-10-24 14:41:47', 'add-by-admin', '2023-10-24 14:41:47', 'add-by-admin', 1, '7a3de640174f68ef3dd196371fa2fa50', '', '', '', ''),
('be5766c8-726a-11ee-869d-ac1f6b69cffc', 'f012a111-0476-11eb-bac2-c2cf57e9c3fe', 'Admin', 'Nellenie Naidoo', '', 'nellenie@south32esdcentre.co.za', '', 'nellenie@south32esdcentre.co.za', 'https://gtrent.tybo.co.za/api//api/upload/uploads/1674620509magicpattern-KfFmwa7m5VQ-unsplash.jpg', '2023-10-24 14:42:08', 'add-by-admin', '2023-10-24 14:42:08', 'add-by-admin', 1, '5565c880a618211cd95827d1609b5198', '', '', '', ''),
('c8e049de-726a-11ee-869d-ac1f6b69cffc', 'f012a111-0476-11eb-bac2-c2cf57e9c3fe', 'Admin', 'Linda Naicker', '', 'linda@dbas.co.za', '', 'linda@dbas.co.za', 'https://gtrent.tybo.co.za/api//api/upload/uploads/1674620509magicpattern-KfFmwa7m5VQ-unsplash.jpg', '2023-10-24 14:42:25', 'add-by-admin', '2023-10-24 14:42:25', 'add-by-admin', 1, 'eb2d45fd9f736e8b3aef5c55b76f2e80', '', '', '', ''),
('d317523e-726a-11ee-869d-ac1f6b69cffc', 'f012a111-0476-11eb-bac2-c2cf57e9c3fe', 'Admin', 'Krian Naidoo', '', 'krian@rbttac.co.za', '', 'krian@rbttac.co.za', 'https://gtrent.tybo.co.za/api//api/upload/uploads/1674620509magicpattern-KfFmwa7m5VQ-unsplash.jpg', '2023-10-24 14:42:42', 'add-by-admin', '2023-10-24 14:46:50', 'add-by-admin', 1, '66cc95bacd3d00d00ba7c6c620f71bf1', '', '', '', '');


ALTER TABLE `nodes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `node_relationships`
--
ALTER TABLE `node_relationships`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `user`
  ADD PRIMARY KEY (`UserId`);


ALTER TABLE `nodes`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;


ALTER TABLE `node_relationships`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

