-- ============================================
-- Website Database Setup Script
-- For: DeviL Mu Website
-- Database: MuOnline
-- ============================================
-- This script creates all necessary tables for the website
-- Uses IF NOT EXISTS pattern to avoid errors if tables already exist
-- ============================================

USE [MuOnline]
GO

-- Ensure OnlineMinutes column exists in memb_stat (used for online time -> credits)
IF EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[memb_stat]') AND type in (N'U'))
BEGIN
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[memb_stat]') AND name = 'OnlineMinutes')
    BEGIN
        ALTER TABLE [dbo].[memb_stat] ADD [OnlineMinutes] [int] NOT NULL DEFAULT(0)
        PRINT 'Column OnlineMinutes added to memb_stat table'
    END
END
GO

PRINT '============================================'
PRINT 'Starting website database setup...'
PRINT '============================================'
GO

-- ============================================
-- REQUIRED GAME SERVER TABLES (for website statistics/queries)
-- ============================================

-- Character Table - Character data (required for rankings, statistics)
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[Character] (
        [AccountID] [varchar](10) NOT NULL,
        [Name] [varchar](10) NOT NULL,
        [cLevel] [int] NOT NULL,
        [LevelUpPoint] [int] NOT NULL,
        [Class] [tinyint] NOT NULL,
        [Experience] [int] NOT NULL,
        [Strength] [int] NOT NULL,
        [Dexterity] [int] NOT NULL,
        [Vitality] [int] NOT NULL,
        [Energy] [int] NOT NULL,
        [Leadership] [int] NOT NULL,
        [Inventory] [varbinary](1728) NULL,
        [MagicList] [varbinary](180) NULL,
        [Money] [int] NOT NULL,
        [Life] [real] NOT NULL,
        [MaxLife] [real] NOT NULL,
        [Mana] [real] NOT NULL,
        [MaxMana] [real] NOT NULL,
        [BP] [real] NOT NULL DEFAULT(0),
        [MaxBP] [real] NOT NULL DEFAULT(0),
        [MapNumber] [smallint] NOT NULL,
        [MapPosX] [smallint] NOT NULL,
        [MapPosY] [smallint] NOT NULL,
        [MapDir] [tinyint] NOT NULL,
        [PkCount] [int] NOT NULL,
        [PkLevel] [int] NOT NULL,
        [PkTime] [int] NOT NULL,
        [MDate] [smalldatetime] NULL,
        [LDate] [smalldatetime] NULL,
        [CtlCode] [tinyint] NOT NULL DEFAULT(0),
        [DbVersion] [tinyint] NOT NULL DEFAULT(1),
        [Quest] [varbinary](50) NULL,
        [ChatLimitTime] [int] NOT NULL DEFAULT(0),
        [FruitPoint] [int] NOT NULL DEFAULT(0),
        [EffectList] [varbinary](208) NULL,
        [FruitAddPoint] [int] NOT NULL DEFAULT(0),
        [FruitSubPoint] [int] NOT NULL DEFAULT(0),
        [Resets] [int] NOT NULL DEFAULT(0),
        [MasterResetCount] [int] NOT NULL DEFAULT(0),
        [IsNewChar] [int] NOT NULL DEFAULT(0),
        [eventPoints] [int] NOT NULL DEFAULT(0),
        [resetTime] [smalldatetime] NULL,
        [SkyEventWins] [int] NOT NULL DEFAULT(0),
        [QuestInCurse] [int] NOT NULL DEFAULT(0),
        [IsVip] [int] NOT NULL DEFAULT(0),
        [VipExpirationTime] [smalldatetime] NULL,
        [hidden] [int] NOT NULL DEFAULT(0),
        [adminlevel] [int] NOT NULL DEFAULT(0),
        [color] [int] NOT NULL DEFAULT(0),
        [customcolor] [varchar](20) NULL,
        [rank] [int] NOT NULL DEFAULT(0),
        [customTitle] [varchar](50) NULL,
        [priority] [int] NOT NULL DEFAULT(0),
        [hofWins] [int] NULL,
        [serialResets] [int] NOT NULL DEFAULT(0),
        [firstResetTime] [smalldatetime] NULL,
        CONSTRAINT [PK_Character] PRIMARY KEY CLUSTERED ([Name] ASC)
    ) ON [PRIMARY]
    PRINT 'Table Character created successfully'
END
ELSE
BEGIN
    PRINT 'Table Character already exists'
    -- Add missing columns if table exists but columns are missing
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'Leadership')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [Leadership] [int] NOT NULL DEFAULT(0)
        PRINT 'Column Leadership added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'BP')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [BP] [real] NOT NULL DEFAULT(0)
        PRINT 'Column BP added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'MaxBP')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [MaxBP] [real] NOT NULL DEFAULT(0)
        PRINT 'Column MaxBP added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'ChatLimitTime')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [ChatLimitTime] [int] NOT NULL DEFAULT(0)
        PRINT 'Column ChatLimitTime added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'FruitPoint')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [FruitPoint] [int] NOT NULL DEFAULT(0)
        PRINT 'Column FruitPoint added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'EffectList')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [EffectList] [varbinary](208) NULL
        PRINT 'Column EffectList added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'FruitAddPoint')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [FruitAddPoint] [int] NOT NULL DEFAULT(0)
        PRINT 'Column FruitAddPoint added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'FruitSubPoint')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [FruitSubPoint] [int] NOT NULL DEFAULT(0)
        PRINT 'Column FruitSubPoint added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'Resets')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [Resets] [int] NOT NULL DEFAULT(0)
        PRINT 'Column Resets added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'MasterResetCount')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [MasterResetCount] [int] NOT NULL DEFAULT(0)
        PRINT 'Column MasterResetCount added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'IsNewChar')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [IsNewChar] [int] NOT NULL DEFAULT(0)
        PRINT 'Column IsNewChar added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'eventPoints')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [eventPoints] [int] NOT NULL DEFAULT(0)
        PRINT 'Column eventPoints added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'resetTime')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [resetTime] [smalldatetime] NULL
        PRINT 'Column resetTime added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'SkyEventWins')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [SkyEventWins] [int] NOT NULL DEFAULT(0)
        PRINT 'Column SkyEventWins added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'QuestInCurse')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [QuestInCurse] [int] NOT NULL DEFAULT(0)
        PRINT 'Column QuestInCurse added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'IsVip')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [IsVip] [int] NOT NULL DEFAULT(0)
        PRINT 'Column IsVip added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'VipExpirationTime')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [VipExpirationTime] [smalldatetime] NULL
        PRINT 'Column VipExpirationTime added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'hidden')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [hidden] [int] NOT NULL DEFAULT(0)
        PRINT 'Column hidden added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'adminlevel')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [adminlevel] [int] NOT NULL DEFAULT(0)
        PRINT 'Column adminlevel added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'color')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [color] [int] NOT NULL DEFAULT(0)
        PRINT 'Column color added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'customcolor')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [customcolor] [varchar](20) NULL
        PRINT 'Column customcolor added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'rank')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [rank] [int] NOT NULL DEFAULT(0)
        PRINT 'Column rank added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'customTitle')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [customTitle] [varchar](50) NULL
        PRINT 'Column customTitle added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'priority')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [priority] [int] NOT NULL DEFAULT(0)
        PRINT 'Column priority added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'hofWins')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [hofWins] [int] NULL
        PRINT 'Column hofWins added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'serialResets')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [serialResets] [int] NOT NULL DEFAULT(0)
        PRINT 'Column serialResets added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'firstResetTime')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [firstResetTime] [smalldatetime] NULL
        PRINT 'Column firstResetTime added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'stones')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [stones] [int] NOT NULL DEFAULT(0)
        PRINT 'Column stones added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'admincode')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [admincode] [varchar](10) NULL
        PRINT 'Column admincode added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'IsMarried')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [IsMarried] [int] NOT NULL DEFAULT(0)
        PRINT 'Column IsMarried added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'MarryName')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [MarryName] [varchar](10) NULL
        PRINT 'Column MarryName added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'QuestInProgress')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [QuestInProgress] [int] NOT NULL DEFAULT(0)
        PRINT 'Column QuestInProgress added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'QuestNumber')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [QuestNumber] [int] NOT NULL DEFAULT(0)
        PRINT 'Column QuestNumber added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'QuestMonsters')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [QuestMonsters] [int] NOT NULL DEFAULT(0)
        PRINT 'Column QuestMonsters added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'dateOf150Reset')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [dateOf150Reset] [smalldatetime] NULL
        PRINT 'Column dateOf150Reset added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'GrandResets')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [GrandResets] [int] NOT NULL DEFAULT(0)
        PRINT 'Column GrandResets added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'StatsId')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [StatsId] [int] NULL
        PRINT 'Column StatsId added to Character table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'StatsExpiry')
    BEGIN
        ALTER TABLE [dbo].[Character] ADD [StatsExpiry] [int] NULL
        PRINT 'Column StatsExpiry added to Character table'
    END
    ELSE
    BEGIN
        -- Convert existing smalldatetime column to int (Unix timestamp)
        IF EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[Character]') AND name = 'StatsExpiry' AND system_type_id = 58)
        BEGIN
            -- smalldatetime has system_type_id = 58
            -- Add temporary column
            ALTER TABLE [dbo].[Character] ADD [StatsExpiry_temp] [int] NULL
            PRINT 'Temporary column StatsExpiry_temp added'
            
            -- Convert smalldatetime to Unix timestamp (seconds since 1970-01-01)
            -- SQL Server: DATEDIFF(second, '1970-01-01', StatsExpiry)
            EXEC('UPDATE [dbo].[Character] SET [StatsExpiry_temp] = DATEDIFF(second, ''1970-01-01 00:00:00'', [StatsExpiry]) WHERE [StatsExpiry] IS NOT NULL')
            PRINT 'Data converted from smalldatetime to Unix timestamp'
            
            -- Drop old column
            ALTER TABLE [dbo].[Character] DROP COLUMN [StatsExpiry]
            PRINT 'Old StatsExpiry column dropped'
            
            -- Rename new column
            EXEC sp_rename '[dbo].[Character].[StatsExpiry_temp]', 'StatsExpiry', 'COLUMN'
            PRINT 'Column StatsExpiry converted from smalldatetime to int'
        END
    END
END
GO

-- CharacterStats Table - Character stats configurations (for double stats feature)
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[CharacterStats]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[CharacterStats] (
        [Id] [int] IDENTITY(1,1) NOT NULL,
        [Name] [varchar](10) NOT NULL,
        [Strength] [int] NOT NULL DEFAULT(0),
        [Dexterity] [int] NOT NULL DEFAULT(0),
        [Vitality] [int] NOT NULL DEFAULT(0),
        [Energy] [int] NOT NULL DEFAULT(0),
        [Leadership] [int] NOT NULL DEFAULT(0),
        CONSTRAINT [PK_CharacterStats] PRIMARY KEY CLUSTERED ([Id] ASC)
    ) ON [PRIMARY]
    PRINT 'Table CharacterStats created successfully'
END
ELSE
BEGIN
    PRINT 'Table CharacterStats already exists'
END
GO

-- AccountCharacter Table - Account character slots (required for character management)
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[AccountCharacter]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[AccountCharacter] (
        [Id] [varchar](10) NOT NULL,
        [GameID1] [varchar](10) NULL,
        [GameID2] [varchar](10) NULL,
        [GameID3] [varchar](10) NULL,
        [GameID4] [varchar](10) NULL,
        [GameID5] [varchar](10) NULL,
        [GameIDC] [varchar](10) NULL,
        CONSTRAINT [PK_AccountCharacter] PRIMARY KEY CLUSTERED ([Id] ASC)
    ) ON [PRIMARY]
    PRINT 'Table AccountCharacter created successfully'
END
ELSE
BEGIN
    PRINT 'Table AccountCharacter already exists'
END
GO

-- GuildMember Table - Guild members (required for guild queries)
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[GuildMember]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[GuildMember] (
        [Name] [varchar](10) NOT NULL,
        [G_Name] [varchar](8) NOT NULL,
        [G_Status] [tinyint] NOT NULL DEFAULT(0),
        CONSTRAINT [PK_GuildMember] PRIMARY KEY CLUSTERED ([Name] ASC)
    ) ON [PRIMARY]
    PRINT 'Table GuildMember created successfully'
END
ELSE
BEGIN
    PRINT 'Table GuildMember already exists'
END
GO

-- Guild Table - Guild data (required for statistics)
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[Guild]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[Guild] (
        [G_Name] [varchar](8) NOT NULL,
        [G_Mark] [varbinary](32) NULL,
        [G_Score] [int] NOT NULL DEFAULT(0),
        [G_Master] [varchar](10) NOT NULL,
        [G_Count] [tinyint] NOT NULL DEFAULT(0),
        [G_Notice] [varchar](60) NULL,
        [G_Type] [int] NOT NULL DEFAULT(0),
        [G_Rival] [varchar](8) NULL,
        [G_Union] [varchar](8) NULL,
        CONSTRAINT [PK_Guild] PRIMARY KEY CLUSTERED ([G_Name] ASC)
    ) ON [PRIMARY]
    PRINT 'Table Guild created successfully'
END
ELSE
BEGIN
    PRINT 'Table Guild already exists'
END
GO

-- MEMB_INFO Table - Account information (required for account queries)
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[MEMB_INFO]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[MEMB_INFO] (
        [memb___id] [varchar](10) NOT NULL,
        [memb__pwd] [varchar](10) NOT NULL,
        [memb_name] [varchar](10) NOT NULL,
        [sno__numb] [varchar](18) NOT NULL,
        [post_code] [varchar](6) NULL,
        [addr_info] [varchar](50) NULL,
        [addr_deta] [varchar](50) NULL,
        [tel__numb] [varchar](18) NULL,
        [phon_numb] [varchar](18) NULL,
        [mail_addr] [varchar](50) NULL,
        [fpas_ques] [varchar](50) NULL,
        [fpas_answ] [varchar](50) NULL,
        [job__code] [varchar](2) NULL,
        [appl_days] [smalldatetime] NULL,
        [modi_days] [smalldatetime] NULL,
        [out__days] [smalldatetime] NULL,
        [true_days] [smalldatetime] NULL,
        [memb_guid] [int] IDENTITY(1,1) NOT NULL,
        [bloc_code] [varchar](1) NULL,
        [ctl1_code] [varchar](1) NULL,
        [fbId] [varchar](50) NULL,
        [fbName] [varchar](100) NULL,
        [fbEmail] [varchar](100) NULL,
        [fbLink] [varchar](255) NULL,
        [rena] [int] NOT NULL DEFAULT(0),
        [exception] [int] NOT NULL DEFAULT(0),
        [notes] [text] NULL,
        [overrideCountry] [varchar](2) NULL,
        [skype] [varchar](200) NULL,
        [langs] [varchar](200) NULL,
        CONSTRAINT [PK_MEMB_INFO] PRIMARY KEY CLUSTERED ([memb___id] ASC),
        CONSTRAINT [IX_MEMB_INFO_memb_guid] UNIQUE NONCLUSTERED ([memb_guid] ASC)
    ) ON [PRIMARY]
    PRINT 'Table MEMB_INFO created successfully'
END
ELSE
BEGIN
    PRINT 'Table MEMB_INFO already exists'
    -- Add missing columns if table exists but columns are missing
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[MEMB_INFO]') AND name = 'fbId')
    BEGIN
        ALTER TABLE [dbo].[MEMB_INFO] ADD [fbId] [varchar](50) NULL
        PRINT 'Column fbId added to MEMB_INFO table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[MEMB_INFO]') AND name = 'fbName')
    BEGIN
        ALTER TABLE [dbo].[MEMB_INFO] ADD [fbName] [varchar](100) NULL
        PRINT 'Column fbName added to MEMB_INFO table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[MEMB_INFO]') AND name = 'fbEmail')
    BEGIN
        ALTER TABLE [dbo].[MEMB_INFO] ADD [fbEmail] [varchar](100) NULL
        PRINT 'Column fbEmail added to MEMB_INFO table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[MEMB_INFO]') AND name = 'fbLink')
    BEGIN
        ALTER TABLE [dbo].[MEMB_INFO] ADD [fbLink] [varchar](255) NULL
        PRINT 'Column fbLink added to MEMB_INFO table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[MEMB_INFO]') AND name = 'rena')
    BEGIN
        ALTER TABLE [dbo].[MEMB_INFO] ADD [rena] [int] NOT NULL DEFAULT(0)
        PRINT 'Column rena added to MEMB_INFO table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[MEMB_INFO]') AND name = 'exception')
    BEGIN
        ALTER TABLE [dbo].[MEMB_INFO] ADD [exception] [int] NOT NULL DEFAULT(0)
        PRINT 'Column exception added to MEMB_INFO table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[MEMB_INFO]') AND name = 'notes')
    BEGIN
        ALTER TABLE [dbo].[MEMB_INFO] ADD [notes] [text] NULL
        PRINT 'Column notes added to MEMB_INFO table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[MEMB_INFO]') AND name = 'overrideCountry')
    BEGIN
        ALTER TABLE [dbo].[MEMB_INFO] ADD [overrideCountry] [varchar](2) NULL
        PRINT 'Column overrideCountry added to MEMB_INFO table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[MEMB_INFO]') AND name = 'skype')
    BEGIN
        ALTER TABLE [dbo].[MEMB_INFO] ADD [skype] [varchar](200) NULL
        PRINT 'Column skype added to MEMB_INFO table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[MEMB_INFO]') AND name = 'langs')
    BEGIN
        ALTER TABLE [dbo].[MEMB_INFO] ADD [langs] [varchar](200) NULL
        PRINT 'Column langs added to MEMB_INFO table'
    END
END
GO

-- MEMB_STAT Table - Account status (required for online status)
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[MEMB_STAT]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[MEMB_STAT] (
        [memb___id] [varchar](10) NOT NULL,
        [ConnectStat] [tinyint] NULL,
        [ServerName] [varchar](50) NULL,
        [IP] [varchar](15) NULL,
        [ConnectTM] [smalldatetime] NULL,
        [disconnecttm] [smalldatetime] NULL,
        CONSTRAINT [PK_MEMB_STAT] PRIMARY KEY CLUSTERED ([memb___id] ASC)
    ) ON [PRIMARY]
    PRINT 'Table MEMB_STAT created successfully'
END
ELSE
BEGIN
    PRINT 'Table MEMB_STAT already exists'
END
GO

-- MEMB_IP Table - IP address history for accounts
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[MEMB_IP]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[MEMB_IP] (
        [memb___id] [varchar](10) NOT NULL,
        [IP] [varchar](15) NULL,
        [ConnectTM] [smalldatetime] NULL,
        [DisConnectTM] [smalldatetime] NULL
    ) ON [PRIMARY]
    PRINT 'Table MEMB_IP created successfully'
END
ELSE
BEGIN
    PRINT 'Table MEMB_IP already exists'
END
GO

-- EVENT_INFO Table - Event information (Devil Square, etc.)
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[EVENT_INFO]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[EVENT_INFO] (
        [CharacterName] [varchar](10) NOT NULL,
        [EventType] [int] NULL,
        [EventData] [varbinary](100) NULL,
        [class] [tinyint] NULL,
        [point] [int] NOT NULL DEFAULT(0),
        CONSTRAINT [PK_EVENT_INFO] PRIMARY KEY CLUSTERED ([CharacterName] ASC)
    ) ON [PRIMARY]
    PRINT 'Table EVENT_INFO created successfully'
END
ELSE
BEGIN
    PRINT 'Table EVENT_INFO already exists'
    -- Add missing columns if table exists but columns are missing
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[EVENT_INFO]') AND name = 'class')
    BEGIN
        ALTER TABLE [dbo].[EVENT_INFO] ADD [class] [tinyint] NULL
        PRINT 'Column class added to EVENT_INFO table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[EVENT_INFO]') AND name = 'point')
    BEGIN
        ALTER TABLE [dbo].[EVENT_INFO] ADD [point] [int] NOT NULL DEFAULT(0)
        PRINT 'Column point added to EVENT_INFO table'
    END
END
GO

-- EVENT_INFO_BC Table - Blood Castle event info
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[EVENT_INFO_BC]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[EVENT_INFO_BC] (
        [CharacterName] [varchar](10) NOT NULL,
        [EventType] [int] NULL,
        [EventData] [varbinary](100) NULL,
        CONSTRAINT [PK_EVENT_INFO_BC] PRIMARY KEY CLUSTERED ([CharacterName] ASC)
    ) ON [PRIMARY]
    PRINT 'Table EVENT_INFO_BC created successfully'
END
ELSE
BEGIN
    PRINT 'Table EVENT_INFO_BC already exists'
END
GO

-- BloodCastle_Ranking Table - Blood Castle rankings
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[BloodCastle_Ranking]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[BloodCastle_Ranking] (
        [Name] [varchar](10) NOT NULL,
        [Points] [int] NOT NULL DEFAULT(0),
        [Wins] [int] NOT NULL DEFAULT(0),
        CONSTRAINT [PK_BloodCastle_Ranking] PRIMARY KEY CLUSTERED ([Name] ASC)
    ) ON [PRIMARY]
    PRINT 'Table BloodCastle_Ranking created successfully'
END
ELSE
BEGIN
    PRINT 'Table BloodCastle_Ranking already exists'
END
GO

-- ============================================
-- WEBSITE-SPECIFIC TABLES
-- ============================================

-- ============================================
-- 1. WebLogs Table - Website activity logging
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[WebLogs]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[WebLogs] (
        [id] [int] IDENTITY(1,1) NOT NULL,
        [time] [int] NOT NULL,
        [account] [varchar](10) NOT NULL,
        [script] [varchar](255) NULL,
        [action] [varchar](255) NULL,
        [IP] [varchar](50) NULL,
        [additional] [text] NULL,
        CONSTRAINT [PK_WebLogs] PRIMARY KEY CLUSTERED ([id] ASC)
    ) ON [PRIMARY] TEXTIMAGE_ON [PRIMARY]
    PRINT 'Table WebLogs created successfully'
END
ELSE
BEGIN
    PRINT 'Table WebLogs already exists'
END
GO

-- ============================================
-- 2. SiteConfigurations Table - Site settings
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[SiteConfigurations]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[SiteConfigurations] (
        [id] [int] IDENTITY(1,1) NOT NULL,
        [maxResets] [int] NOT NULL DEFAULT(0),
        [configName] [varchar](50) NULL,
        [configValue] [text] NULL,
        CONSTRAINT [PK_SiteConfigurations] PRIMARY KEY CLUSTERED ([id] ASC)
    ) ON [PRIMARY] TEXTIMAGE_ON [PRIMARY]
    
    -- Insert default configuration
    IF NOT EXISTS (SELECT * FROM [SiteConfigurations] WHERE [maxResets] > 0)
    BEGIN
        INSERT INTO [SiteConfigurations] ([maxResets]) VALUES (66)
        PRINT 'Default configuration inserted: maxResets = 66'
    END
    
    PRINT 'Table SiteConfigurations created successfully'
END
ELSE
BEGIN
    PRINT 'Table SiteConfigurations already exists'
    -- Ensure default configuration exists
    IF NOT EXISTS (SELECT * FROM [SiteConfigurations] WHERE [maxResets] > 0)
    BEGIN
        INSERT INTO [SiteConfigurations] ([maxResets]) VALUES (66)
        PRINT 'Default configuration inserted: maxResets = 66'
    END
END
GO

-- ============================================
-- 3. Market Table - Item marketplace
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[Market]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[Market] (
        [marketId] [int] IDENTITY(1,1) NOT NULL,
        [account] [varchar](10) NOT NULL,
        [credits] [int] NOT NULL DEFAULT(0),
        [uid] [int] NOT NULL,
        [itemHex] [varchar](100) NOT NULL,
        [optionsCount] [int] NOT NULL DEFAULT(0),
        [time] [int] NOT NULL,
        [serial] [varchar](20) NOT NULL,
        [sold] [int] NOT NULL DEFAULT(0),
        [buyer] [varchar](10) NULL,
        CONSTRAINT [PK_Market] PRIMARY KEY CLUSTERED ([marketId] ASC)
    ) ON [PRIMARY]
    PRINT 'Table Market created successfully'
END
ELSE
BEGIN
    PRINT 'Table Market already exists'
END
GO

-- ============================================
-- 4. Market_Prices Table - Market item prices
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[Market_Prices]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[Market_Prices] (
        [id] [int] IDENTITY(1,1) NOT NULL,
        [marketId] [int] NOT NULL,
        [item] [varchar](50) NOT NULL,
        [amount] [int] NOT NULL DEFAULT(0),
        CONSTRAINT [PK_Market_Prices] PRIMARY KEY CLUSTERED ([id] ASC)
    ) ON [PRIMARY]
    PRINT 'Table Market_Prices created successfully'
END
ELSE
BEGIN
    PRINT 'Table Market_Prices already exists'
END
GO

-- ============================================
-- 5. Votehere Table - Voting system
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[Votehere]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[Votehere] (
        [account] [varchar](10) NOT NULL,
        [VoteEnd] [int] NOT NULL,
        [ip] [varchar](50) NOT NULL,
        [bannerid] [varchar](50) NOT NULL
    ) ON [PRIMARY]
    PRINT 'Table Votehere created successfully'
END
ELSE
BEGIN
    PRINT 'Table Votehere already exists'
END
GO

-- ============================================
-- 6. VoteLog Table - Vote logging
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[VoteLog]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[VoteLog] (
        [id] [int] IDENTITY(1,1) NOT NULL,
        [account] [varchar](10) NOT NULL,
        [date] [datetime] NOT NULL,
        [credits] [int] NOT NULL DEFAULT(0),
        [ip] [varchar](50) NULL,
        CONSTRAINT [PK_VoteLog] PRIMARY KEY CLUSTERED ([id] ASC)
    ) ON [PRIMARY]
    PRINT 'Table VoteLog created successfully'
END
ELSE
BEGIN
    PRINT 'Table VoteLog already exists'
END
GO

-- ============================================
-- 7. ImportedRena Table - Track imported rena items
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[ImportedRena]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[ImportedRena] (
        [id] [int] IDENTITY(1,1) NOT NULL,
        [serial] [varchar](20) NOT NULL,
        CONSTRAINT [PK_ImportedRena] PRIMARY KEY CLUSTERED ([id] ASC),
        CONSTRAINT [UQ_ImportedRena_serial] UNIQUE ([serial])
    ) ON [PRIMARY]
    PRINT 'Table ImportedRena created successfully'
END
ELSE
BEGIN
    PRINT 'Table ImportedRena already exists'
END
GO

-- ============================================
-- 8. ImportedStone Table - Track imported stone items
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[ImportedStone]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[ImportedStone] (
        [id] [int] IDENTITY(1,1) NOT NULL,
        [serial] [varchar](20) NOT NULL,
        CONSTRAINT [PK_ImportedStone] PRIMARY KEY CLUSTERED ([id] ASC),
        CONSTRAINT [UQ_ImportedStone_serial] UNIQUE ([serial])
    ) ON [PRIMARY]
    PRINT 'Table ImportedStone created successfully'
END
ELSE
BEGIN
    PRINT 'Table ImportedStone already exists'
END
GO

-- ============================================
-- 9. AllItems Table - Item database
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[AllItems] (
        [uid] [int] IDENTITY(1,1) NOT NULL,
        [id] [int] NOT NULL,
        [type] [int] NOT NULL,
        [name] [varchar](51) NOT NULL,
        [category] [int] NOT NULL DEFAULT(0),
        [X] [int] NULL,
        [Y] [int] NULL,
        [stickLevel] [int] NOT NULL DEFAULT(0),
        [ex_type] [int] NOT NULL DEFAULT(0),
        [forsale] [int] NOT NULL DEFAULT(0),
        CONSTRAINT [PK_AllItems] PRIMARY KEY CLUSTERED ([uid] ASC)
    ) ON [PRIMARY]
    PRINT 'Table AllItems created successfully'
END
ELSE
BEGIN
    PRINT 'Table AllItems already exists'
    -- Rename lowercase x,y to uppercase X,Y if they exist (case-sensitive check)
    IF EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name COLLATE SQL_Latin1_General_CP1_CS_AS = 'x')
        AND NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name COLLATE SQL_Latin1_General_CP1_CS_AS = 'X')
    BEGIN
        EXEC sp_rename '[dbo].[AllItems].[x]', 'X', 'COLUMN'
        PRINT 'Column x renamed to X in AllItems table'
    END
    IF EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name COLLATE SQL_Latin1_General_CP1_CS_AS = 'y')
        AND NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name COLLATE SQL_Latin1_General_CP1_CS_AS = 'Y')
    BEGIN
        EXEC sp_rename '[dbo].[AllItems].[y]', 'Y', 'COLUMN'
        PRINT 'Column y renamed to Y in AllItems table'
    END
    -- Add missing columns from original schema if they don't exist
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'credits')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [credits] [int] NOT NULL DEFAULT(0)
        PRINT 'Column credits added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'X')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [X] [int] NULL
        PRINT 'Column X added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'Y')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [Y] [int] NULL
        PRINT 'Column Y added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'str')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [str] [int] NULL
        PRINT 'Column str added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'agi')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [agi] [int] NULL
        PRINT 'Column agi added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'nrg')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [nrg] [int] NULL
        PRINT 'Column nrg added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'cmd')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [cmd] [int] NULL
        PRINT 'Column cmd added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'luck')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [luck] [int] NULL
        PRINT 'Column luck added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'skill')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [skill] [int] NULL
        PRINT 'Column skill added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'hasLevel')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [hasLevel] [int] NULL
        PRINT 'Column hasLevel added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'default_durability')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [default_durability] [int] NULL
        PRINT 'Column default_durability added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'hasOption')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [hasOption] [int] NOT NULL DEFAULT(0)
        PRINT 'Column hasOption added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'optionType')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [optionType] [int] NOT NULL DEFAULT(0)
        PRINT 'Column optionType added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'stickLevel')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [stickLevel] [int] NULL
        PRINT 'Column stickLevel added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'maxitop')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [maxitop] [int] NULL
        PRINT 'Column maxitop added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'maxitlv')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [maxitlv] [int] NULL
        PRINT 'Column maxitlv added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'maxitxl')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [maxitxl] [int] NULL
        PRINT 'Column maxitxl added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'cansellitem')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [cansellitem] [int] NULL
        PRINT 'Column cansellitem added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'class')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [class] [int] NULL
        PRINT 'Column class added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'groupid')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [groupid] [int] NULL
        PRINT 'Column groupid added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'power')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [power] [int] NOT NULL DEFAULT(0)
        PRINT 'Column power added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'image')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [image] [varchar](50) NULL
        PRINT 'Column image added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'uniqueItemEnabled')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [uniqueItemEnabled] [smallint] NOT NULL DEFAULT(0)
        PRINT 'Column uniqueItemEnabled added to AllItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'prestigeItemEnabled')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [prestigeItemEnabled] [smallint] NOT NULL DEFAULT(0)
        PRINT 'Column prestigeItemEnabled added to AllItems table'
    END
    -- Add category column if it doesn't exist
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'category')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [category] [int] NOT NULL DEFAULT(0)
        PRINT 'Column category added to AllItems table'
    END
    -- Add forsale column if it doesn't exist
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems]') AND name = 'forsale')
    BEGIN
        ALTER TABLE [dbo].[AllItems] ADD [forsale] [int] NOT NULL DEFAULT(0)
        PRINT 'Column forsale added to AllItems table'
    END
END
GO

-- ============================================
-- 10. AllItems_AncientItems Table - Ancient items
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[AllItems_AncientItems]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[AllItems_AncientItems] (
        [setId] [int] NOT NULL,
        [id] [int] NOT NULL,
        [type] [int] NOT NULL,
        [ancientType] [int] NOT NULL,
        [price] [int] NOT NULL,
        [uid] [int] NOT NULL
    ) ON [PRIMARY]
    PRINT 'Table AllItems_AncientItems created successfully'
END
ELSE
BEGIN
    PRINT 'Table AllItems_AncientItems already exists'
    -- Ensure missing columns from original schema exist
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems_AncientItems]') AND name = 'setId')
    BEGIN
        ALTER TABLE [dbo].[AllItems_AncientItems] ADD [setId] [int] NOT NULL DEFAULT(0)
        PRINT 'Column setId added to AllItems_AncientItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems_AncientItems]') AND name = 'price')
    BEGIN
        ALTER TABLE [dbo].[AllItems_AncientItems] ADD [price] [int] NOT NULL DEFAULT(0)
        PRINT 'Column price added to AllItems_AncientItems table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[AllItems_AncientItems]') AND name = 'uid')
    BEGIN
        ALTER TABLE [dbo].[AllItems_AncientItems] ADD [uid] [int] NOT NULL DEFAULT(0)
        PRINT 'Column uid added to AllItems_AncientItems table'
    END
END
GO

-- ============================================
-- 11. AllItems_AncientSets Table - Ancient sets
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[AllItems_AncientSets]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[AllItems_AncientSets] (
        [id] [int] IDENTITY(1,1) NOT NULL,
        [name] [varchar](100) NOT NULL,
        CONSTRAINT [PK_AllItems_AncientSets] PRIMARY KEY CLUSTERED ([id] ASC)
    ) ON [PRIMARY]
    PRINT 'Table AllItems_AncientSets created successfully'
END
ELSE
BEGIN
    PRINT 'Table AllItems_AncientSets already exists'
END
GO

-- ============================================
-- 12. MEMB_CREDITS Table - Credits system
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[MEMB_CREDITS]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[MEMB_CREDITS] (
        [memb___id] [varchar](10) NOT NULL,
        [credits] [int] NOT NULL DEFAULT(0),
        CONSTRAINT [PK_MEMB_CREDITS] PRIMARY KEY CLUSTERED ([memb___id] ASC)
    ) ON [PRIMARY]
    PRINT 'Table MEMB_CREDITS created successfully'
END
ELSE
BEGIN
    PRINT 'Table MEMB_CREDITS already exists'
END
GO

-- ============================================
-- 13. warehouse Table - Main vault storage
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[warehouse]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[warehouse](
        [AccountID] [varchar](10) NOT NULL,
        [Items] [varbinary](1920) NULL,
        [Money] [int] NULL,
        [EndUseDate] [smalldatetime] NULL,
        [DbVersion] [tinyint] NULL,
        [pw] [smallint] NULL,
        [MultiVault] [int] NOT NULL,
        [Items01] [varbinary](1920) NULL,
        [Items02] [varbinary](1920) NULL,
        [Items03] [varbinary](1920) NULL,
        [Items04] [varbinary](1920) NULL,
        [Items05] [varbinary](1920) NULL,
        [Items06] [varbinary](1920) NULL,
        [Items07] [varbinary](1920) NULL,
        [Items08] [varbinary](1920) NULL,
        [Items09] [varbinary](1920) NULL,
        [Items10] [varbinary](1920) NULL,
        CONSTRAINT [PK_warehouse] PRIMARY KEY CLUSTERED ([AccountID] ASC)
    ) ON [PRIMARY]
    PRINT 'Table warehouse created successfully'
END
ELSE
BEGIN
    PRINT 'Table warehouse already exists'
    -- Ensure all expected columns exist
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[warehouse]') AND name = 'Money')
    BEGIN
        ALTER TABLE [dbo].[warehouse] ADD [Money] [int] NULL
        PRINT 'Column Money added to warehouse table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[warehouse]') AND name = 'EndUseDate')
    BEGIN
        ALTER TABLE [dbo].[warehouse] ADD [EndUseDate] [smalldatetime] NULL
        PRINT 'Column EndUseDate added to warehouse table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[warehouse]') AND name = 'DbVersion')
    BEGIN
        ALTER TABLE [dbo].[warehouse] ADD [DbVersion] [tinyint] NULL
        PRINT 'Column DbVersion added to warehouse table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[warehouse]') AND name = 'pw')
    BEGIN
        ALTER TABLE [dbo].[warehouse] ADD [pw] [smallint] NULL
        PRINT 'Column pw added to warehouse table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[warehouse]') AND name = 'MultiVault')
    BEGIN
        ALTER TABLE [dbo].[warehouse] ADD [MultiVault] [int] NOT NULL DEFAULT(1)
        PRINT 'Column MultiVault added to warehouse table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[warehouse]') AND name = 'Items01')
    BEGIN
        ALTER TABLE [dbo].[warehouse] ADD [Items01] [varbinary](1920) NULL
        PRINT 'Column Items01 added to warehouse table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[warehouse]') AND name = 'Items02')
    BEGIN
        ALTER TABLE [dbo].[warehouse] ADD [Items02] [varbinary](1920) NULL
        PRINT 'Column Items02 added to warehouse table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[warehouse]') AND name = 'Items03')
    BEGIN
        ALTER TABLE [dbo].[warehouse] ADD [Items03] [varbinary](1920) NULL
        PRINT 'Column Items03 added to warehouse table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[warehouse]') AND name = 'Items04')
    BEGIN
        ALTER TABLE [dbo].[warehouse] ADD [Items04] [varbinary](1920) NULL
        PRINT 'Column Items04 added to warehouse table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[warehouse]') AND name = 'Items05')
    BEGIN
        ALTER TABLE [dbo].[warehouse] ADD [Items05] [varbinary](1920) NULL
        PRINT 'Column Items05 added to warehouse table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[warehouse]') AND name = 'Items06')
    BEGIN
        ALTER TABLE [dbo].[warehouse] ADD [Items06] [varbinary](1920) NULL
        PRINT 'Column Items06 added to warehouse table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[warehouse]') AND name = 'Items07')
    BEGIN
        ALTER TABLE [dbo].[warehouse] ADD [Items07] [varbinary](1920) NULL
        PRINT 'Column Items07 added to warehouse table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[warehouse]') AND name = 'Items08')
    BEGIN
        ALTER TABLE [dbo].[warehouse] ADD [Items08] [varbinary](1920) NULL
        PRINT 'Column Items08 added to warehouse table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[warehouse]') AND name = 'Items09')
    BEGIN
        ALTER TABLE [dbo].[warehouse] ADD [Items09] [varbinary](1920) NULL
        PRINT 'Column Items09 added to warehouse table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[warehouse]') AND name = 'Items10')
    BEGIN
        ALTER TABLE [dbo].[warehouse] ADD [Items10] [varbinary](1920) NULL
        PRINT 'Column Items10 added to warehouse table'
    END
END
GO

-- ============================================
-- 14. MEMB_SMS Table - SMS credits
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[MEMB_SMS]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[MEMB_SMS] (
        [memb___id] [varchar](10) NOT NULL,
        [sms] [int] NOT NULL DEFAULT(0),
        CONSTRAINT [PK_MEMB_SMS] PRIMARY KEY CLUSTERED ([memb___id] ASC)
    ) ON [PRIMARY]
    PRINT 'Table MEMB_SMS created successfully'
END
ELSE
BEGIN
    PRINT 'Table MEMB_SMS already exists'
END
GO

-- ============================================
-- 14. ExtWareHouse Table - Extended warehouse
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[ExtWareHouse]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[ExtWareHouse] (
        [AccountID] [varchar](10) NOT NULL,
        [Items] [varbinary](3840) NULL,
        [DbVersion] [int] NOT NULL DEFAULT(1),
        CONSTRAINT [PK_ExtWareHouse] PRIMARY KEY CLUSTERED ([AccountID] ASC)
    ) ON [PRIMARY]
    PRINT 'Table ExtWareHouse created successfully'
END
ELSE
BEGIN
    PRINT 'Table ExtWareHouse already exists'
END
GO

-- ============================================
-- 15. banacc Table - Account bans
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[banacc]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[banacc] (
        [account] [varchar](10) NOT NULL,
        [bantime] [int] NOT NULL,
        [unbantime] [int] NOT NULL,
        [vbantime] [varchar](50) NULL,
        [vunbantime] [varchar](50) NULL,
        [reason] [varchar](255) NULL,
        [bdays] [int] NOT NULL DEFAULT(0),
        [who] [varchar](50) NULL,
        CONSTRAINT [PK_banacc] PRIMARY KEY CLUSTERED ([account] ASC)
    ) ON [PRIMARY]
    PRINT 'Table banacc created successfully'
END
ELSE
BEGIN
    PRINT 'Table banacc already exists'
END
GO

-- ============================================
-- 16. BlockedIPs Table - IP blocking from login attempts
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[BlockedIPs]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[BlockedIPs] (
        [id] [int] IDENTITY(1,1) NOT NULL,
        [ip] [varchar](50) NOT NULL,
        [expires] [int] NOT NULL,
        CONSTRAINT [PK_BlockedIPs] PRIMARY KEY CLUSTERED ([id] ASC)
    ) ON [PRIMARY]
    PRINT 'Table BlockedIPs created successfully'
END
ELSE
BEGIN
    PRINT 'Table BlockedIPs already exists'
END
GO

-- ============================================
-- 17. LoginAttempt Table - Login attempt tracking
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[LoginAttempt]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[LoginAttempt] (
        [id] [int] IDENTITY(1,1) NOT NULL,
        [ip] [varchar](50) NOT NULL,
        [time] [int] NOT NULL,
        CONSTRAINT [PK_LoginAttempt] PRIMARY KEY CLUSTERED ([id] ASC)
    ) ON [PRIMARY]
    PRINT 'Table LoginAttempt created successfully'
END
ELSE
BEGIN
    PRINT 'Table LoginAttempt already exists'
END
GO

-- ============================================
-- 18. desban Table - Character bans
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[desban]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[desban] (
        [name] [varchar](10) NOT NULL,
        [bantime] [int] NOT NULL,
        [unbantime] [int] NOT NULL,
        [vbantime] [varchar](50) NULL,
        [vunbantime] [varchar](50) NULL,
        [reason] [varchar](255) NULL,
        [bdays] [int] NOT NULL DEFAULT(0),
        [who] [varchar](50) NULL,
        [screen1] [varchar](255) NULL,
        [screen2] [varchar](255) NULL,
        [screen3] [varchar](255) NULL,
        CONSTRAINT [PK_desban] PRIMARY KEY CLUSTERED ([name] ASC)
    ) ON [PRIMARY]
    PRINT 'Table desban created successfully'
END
ELSE
BEGIN
    PRINT 'Table desban already exists'
END
GO

-- ============================================
-- 19. warnings Table - Character warnings
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[warnings]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[warnings] (
        [Name] [varchar](10) NOT NULL,
        [warning] [int] NOT NULL DEFAULT(0),
        [reason1] [varchar](255) NULL,
        [reason2] [varchar](255) NULL,
        [reason3] [varchar](255) NULL,
        [who1] [varchar](50) NULL,
        [who2] [varchar](50) NULL,
        [who3] [varchar](50) NULL,
        CONSTRAINT [PK_warnings] PRIMARY KEY CLUSTERED ([Name] ASC)
    ) ON [PRIMARY]
    PRINT 'Table warnings created successfully'
END
ELSE
BEGIN
    PRINT 'Table warnings already exists'
END
GO

-- ============================================
-- 20. webshop_categories Table - Webshop categories
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[webshop_categories]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[webshop_categories] (
        [id] [int] NOT NULL,
        [name] [varchar](50) NOT NULL,
        [position] [int] NOT NULL DEFAULT(0),
        CONSTRAINT [PK_webshop_categories] PRIMARY KEY CLUSTERED ([id] ASC)
    ) ON [PRIMARY]
    
    -- Insert default webshop categories
    IF NOT EXISTS (SELECT * FROM [webshop_categories])
    BEGIN
        INSERT INTO [webshop_categories] ([id], [name], [position]) VALUES
            (1, 'Weapons', 1),
            (2, 'Armor', 2),
            (3, 'Accessories', 3),
            (4, 'Wings', 4),
            (5, 'Pets', 5),
            (6, 'Items', 6),
            (7, 'Sets', 7),
            (8, 'Other', 8)
        PRINT 'Default webshop categories inserted'
    END
    
    PRINT 'Table webshop_categories created successfully'
END
ELSE
BEGIN
    PRINT 'Table webshop_categories already exists'
    -- Ensure default categories exist
    IF NOT EXISTS (SELECT * FROM [webshop_categories] WHERE [id] = 1)
    BEGIN
        INSERT INTO [webshop_categories] ([id], [name], [position]) VALUES
            (1, 'Weapons', 1),
            (2, 'Armor', 2),
            (3, 'Accessories', 3),
            (4, 'Wings', 4),
            (5, 'Pets', 5),
            (6, 'Items', 6),
            (7, 'Sets', 7),
            (8, 'Other', 8)
        PRINT 'Default webshop categories inserted'
    END
END
GO

-- ============================================
-- 21. WebBank Table - Web bank item storage
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[WebBank]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[WebBank] (
        [memb___id] [varchar](10) NOT NULL,
        [item] [varchar](50) NOT NULL,
        [amount] [int] NOT NULL DEFAULT(0),
        CONSTRAINT [PK_WebBank] PRIMARY KEY CLUSTERED ([memb___id] ASC, [item] ASC)
    ) ON [PRIMARY]
    PRINT 'Table WebBank created successfully'
END
ELSE
BEGIN
    PRINT 'Table WebBank already exists'
END
GO

-- ============================================
-- 22. EventWins Table - Event wins tracking
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[EventWins]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[EventWins] (
        [ID] [int] IDENTITY(1,1) NOT NULL,
        [name] [varchar](10) NOT NULL,
        [event] [varchar](50) NOT NULL,
        [date] [date] NOT NULL,
        CONSTRAINT [PK_EventWins] PRIMARY KEY CLUSTERED ([ID] ASC)
    ) ON [PRIMARY]
    PRINT 'Table EventWins created successfully'
END
ELSE
BEGIN
    PRINT 'Table EventWins already exists'
END
GO

-- ============================================
-- 23. CharactersDeletedLog Table - Deleted characters log
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[CharactersDeletedLog]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[CharactersDeletedLog] (
        [deletedCharID] [int] IDENTITY(1,1) NOT NULL,
        [accountId] [varchar](10) NOT NULL,
        [name] [varchar](10) NOT NULL,
        [class] [tinyint] NULL,
        [Resets] [int] NULL,
        [ip] [varchar](50) NULL,
        [date] [smalldatetime] NULL,
        [restoreAvailable] [int] NOT NULL DEFAULT(1),
        [cLevel] [smallint] NULL,
        [LevelUpPoint] [int] NULL,
        [Experience] [bigint] NULL,
        [Strength] [int] NULL,
        [Dexterity] [int] NULL,
        [Vitality] [int] NULL,
        [Energy] [int] NULL,
        [Inventory] [varbinary](3840) NULL,
        [MagicList] [varbinary](1800) NULL,
        [Money] [bigint] NULL,
        [MapNumber] [tinyint] NULL,
        [MapPosX] [smallint] NULL,
        [MapPosY] [smallint] NULL,
        [MapDir] [tinyint] NULL,
        [PkCount] [int] NULL,
        [PkLevel] [int] NULL,
        [PkTime] [int] NULL,
        [MDate] [smalldatetime] NULL,
        [LDate] [smalldatetime] NULL,
        [CtlCode] [int] NULL,
        [DbVersion] [int] NULL,
        [Quest] [varbinary](20) NULL,
        [stones] [int] NULL,
        [serialResets] [int] NULL,
        [firstResetTime] [smalldatetime] NULL,
        [IsMarried] [int] NULL,
        [MarryName] [varchar](10) NULL,
        [QuestInProgress] [int] NULL,
        [QuestNumber] [int] NULL,
        [QuestMonsters] [int] NULL,
        [dateOf150Reset] [smalldatetime] NULL,
        [hofWins] [int] NULL,
        [eventPoints] [int] NULL,
        [QuestInCurse] [int] NULL,
        [SkyEventWins] [int] NULL,
        [IsVip] [int] NULL,
        [VipExpirationTime] [smalldatetime] NULL,
        [resetTime] [smalldatetime] NULL,
        CONSTRAINT [PK_CharactersDeletedLog] PRIMARY KEY CLUSTERED ([deletedCharID] ASC)
    ) ON [PRIMARY]
    PRINT 'Table CharactersDeletedLog created successfully'
END
ELSE
BEGIN
    PRINT 'Table CharactersDeletedLog already exists'
END
GO

-- ============================================
-- Stored Procedures
-- ============================================

-- ============================================
-- XCredits Procedure
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[XCredits]') AND type in (N'P', N'PC'))
BEGIN
    EXEC('
    CREATE PROCEDURE [dbo].[XCredits]
        @username VARCHAR(10),
        @credits int
    AS
    BEGIN
        IF ((SELECT COUNT(*) FROM [MEMB_CREDITS] WHERE [memb___id]=@username) != 1) 
            INSERT INTO [MEMB_CREDITS] (memb___id, credits) VALUES (@username, 0);
        
        UPDATE [MEMB_CREDITS] SET [credits]=[credits]+@credits WHERE [memb___id]=@username;
        SELECT [credits] AS QueryResult FROM [MEMB_CREDITS] WHERE [memb___id]=@username
    END
    ')
    PRINT 'Stored procedure XCredits created successfully'
END
ELSE
BEGIN
    PRINT 'Stored procedure XCredits already exists'
END
GO

-- ============================================
-- SMS Procedure
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[SMS]') AND type in (N'P', N'PC'))
BEGIN
    EXEC('
    CREATE PROCEDURE [dbo].[SMS]
        @username VARCHAR(10),
        @sms int
    AS
    BEGIN
        IF ((SELECT COUNT(*) FROM [MEMB_SMS] WHERE [memb___id]=@username) != 1) 
            INSERT INTO [MEMB_SMS] (memb___id, sms) VALUES (@username, 0);
        
        UPDATE [MEMB_SMS] SET [sms]=[sms]+@sms WHERE [memb___id]=@username;
        SELECT [sms] AS QueryResult FROM [MEMB_SMS] WHERE [memb___id]=@username
    END
    ')
    PRINT 'Stored procedure SMS created successfully'
END
ELSE
BEGIN
    PRINT 'Stored procedure SMS already exists'
END
GO

-- ============================================
-- WZ_GetItemSerial Procedure (for Warzone server)
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[WZ_GetItemSerial]') AND type in (N'P', N'PC'))
BEGIN
    EXEC('
    CREATE PROCEDURE [dbo].[WZ_GetItemSerial]
    AS
    BEGIN
        DECLARE @serial VARCHAR(8)
        SET @serial = RIGHT(''00000000'' + CAST(CAST(RAND() * 99999999 AS INT) AS VARCHAR), 8)
        SELECT @serial AS serial
    END
    ')
    PRINT 'Stored procedure WZ_GetItemSerial created successfully'
END
ELSE
BEGIN
    PRINT 'Stored procedure WZ_GetItemSerial already exists'
END
GO

-- ============================================
-- InventoryEdit Table - Item Editor table
-- ============================================
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[InventoryEdit]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[InventoryEdit] (
        [uid] [int] IDENTITY(1,1) NOT NULL,
        [id] [int] NOT NULL,
        [type] [int] NOT NULL,
        [ex_type] [int] NOT NULL,
        [name] [varchar](51) NOT NULL,
        [credits] [int] NOT NULL,
        [X] [int] NULL,
        [Y] [int] NULL,
        [str] [int] NULL,
        [agi] [int] NULL,
        [nrg] [int] NULL,
        [cmd] [int] NULL,
        [luck] [int] NULL,
        [skill] [int] NULL,
        [hasLevel] [int] NULL,
        [default_durability] [int] NULL,
        [hasOption] [int] NOT NULL,
        [optionType] [int] NOT NULL,
        [category] [int] NULL,
        [stickLevel] [int] NULL,
        [maxitop] [int] NULL,
        [maxitlv] [int] NULL,
        [maxitxl] [int] NULL,
        [cansellitem] [int] NULL,
        [class] [int] NULL,
        [groupid] [int] NULL,
        CONSTRAINT [PK_InventoryEdit] PRIMARY KEY CLUSTERED ([uid] ASC)
    ) ON [PRIMARY]
    PRINT 'Table InventoryEdit created successfully'
    PRINT 'NOTE: You need to populate InventoryEdit table with item data from edit/db/InventoryEdit.txt'
END
ELSE
BEGIN
    PRINT 'Table InventoryEdit already exists'
    -- Add missing columns if they don't exist
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[InventoryEdit]') AND name = 'X')
    BEGIN
        ALTER TABLE [dbo].[InventoryEdit] ADD [X] [int] NULL
        PRINT 'Column X added to InventoryEdit table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[InventoryEdit]') AND name = 'Y')
    BEGIN
        ALTER TABLE [dbo].[InventoryEdit] ADD [Y] [int] NULL
        PRINT 'Column Y added to InventoryEdit table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[InventoryEdit]') AND name = 'str')
    BEGIN
        ALTER TABLE [dbo].[InventoryEdit] ADD [str] [int] NULL
        PRINT 'Column str added to InventoryEdit table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[InventoryEdit]') AND name = 'agi')
    BEGIN
        ALTER TABLE [dbo].[InventoryEdit] ADD [agi] [int] NULL
        PRINT 'Column agi added to InventoryEdit table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[InventoryEdit]') AND name = 'nrg')
    BEGIN
        ALTER TABLE [dbo].[InventoryEdit] ADD [nrg] [int] NULL
        PRINT 'Column nrg added to InventoryEdit table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[InventoryEdit]') AND name = 'cmd')
    BEGIN
        ALTER TABLE [dbo].[InventoryEdit] ADD [cmd] [int] NULL
        PRINT 'Column cmd added to InventoryEdit table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[InventoryEdit]') AND name = 'luck')
    BEGIN
        ALTER TABLE [dbo].[InventoryEdit] ADD [luck] [int] NULL
        PRINT 'Column luck added to InventoryEdit table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[InventoryEdit]') AND name = 'skill')
    BEGIN
        ALTER TABLE [dbo].[InventoryEdit] ADD [skill] [int] NULL
        PRINT 'Column skill added to InventoryEdit table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[InventoryEdit]') AND name = 'hasLevel')
    BEGIN
        ALTER TABLE [dbo].[InventoryEdit] ADD [hasLevel] [int] NULL
        PRINT 'Column hasLevel added to InventoryEdit table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[InventoryEdit]') AND name = 'default_durability')
    BEGIN
        ALTER TABLE [dbo].[InventoryEdit] ADD [default_durability] [int] NULL
        PRINT 'Column default_durability added to InventoryEdit table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[InventoryEdit]') AND name = 'category')
    BEGIN
        ALTER TABLE [dbo].[InventoryEdit] ADD [category] [int] NULL
        PRINT 'Column category added to InventoryEdit table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[InventoryEdit]') AND name = 'stickLevel')
    BEGIN
        ALTER TABLE [dbo].[InventoryEdit] ADD [stickLevel] [int] NULL
        PRINT 'Column stickLevel added to InventoryEdit table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[InventoryEdit]') AND name = 'maxitop')
    BEGIN
        ALTER TABLE [dbo].[InventoryEdit] ADD [maxitop] [int] NULL
        PRINT 'Column maxitop added to InventoryEdit table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[InventoryEdit]') AND name = 'maxitlv')
    BEGIN
        ALTER TABLE [dbo].[InventoryEdit] ADD [maxitlv] [int] NULL
        PRINT 'Column maxitlv added to InventoryEdit table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[InventoryEdit]') AND name = 'maxitxl')
    BEGIN
        ALTER TABLE [dbo].[InventoryEdit] ADD [maxitxl] [int] NULL
        PRINT 'Column maxitxl added to InventoryEdit table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[InventoryEdit]') AND name = 'cansellitem')
    BEGIN
        ALTER TABLE [dbo].[InventoryEdit] ADD [cansellitem] [int] NULL
        PRINT 'Column cansellitem added to InventoryEdit table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[InventoryEdit]') AND name = 'class')
    BEGIN
        ALTER TABLE [dbo].[InventoryEdit] ADD [class] [int] NULL
        PRINT 'Column class added to InventoryEdit table'
    END
    IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[dbo].[InventoryEdit]') AND name = 'groupid')
    BEGIN
        ALTER TABLE [dbo].[InventoryEdit] ADD [groupid] [int] NULL
        PRINT 'Column groupid added to InventoryEdit table'
    END
END
GO

PRINT '============================================'
PRINT 'Website database setup completed!'
PRINT '============================================'
PRINT ''
PRINT 'All website-related tables and stored procedures have been created.'
PRINT 'Initial data has been inserted where needed.'
PRINT ''
PRINT 'IMPORTANT: The InventoryEdit table has been created but is empty.'
PRINT 'To use the Item Editor, you need to populate it with item data.'
PRINT 'Run the SQL script from: edit/db/InventoryEdit.txt'
GO
