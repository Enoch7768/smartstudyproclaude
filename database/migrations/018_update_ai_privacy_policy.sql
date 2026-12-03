UPDATE page_revisions
SET content_snapshot_json = json_set(content_snapshot_json, '$.blocks[0].content.body', 'This policy explains how SmartStudyPro uses information when you use the AI learning companion. It should be reviewed by a qualified privacy professional for the laws and requirements that apply to your organisation and users.

## Information used by the AI companion
When you send a message, SmartStudyPro sends that message and up to the eight most recent messages in the same conversation to its AI service provider (currently Groq) to generate a response. Depending on the question, SmartStudyPro may also send relevant excerpts from lessons in courses you are enrolled in and basic details of published course listings.

## Optional learning personalization
Personalization is off unless you turn it on in the AI companion. If enabled, the AI may receive a limited summary of your enrolled courses and lesson progress. Saved AI memory is a separate optional setting. Only the short learning preferences, goals or current focus items you explicitly save are included when saved-memory use is enabled. SmartStudyPro does not automatically turn conversations into long-term memories.

## Information not included as AI context
SmartStudyPro does not intentionally include your password, authentication tokens, payment-card or mobile-money details, private messages with other users, or unrelated account records in AI prompts. Do not enter sensitive personal information into the AI chat or saved memories.

## Conversations and saved memories
AI conversations are stored in your SmartStudyPro account so you can view your conversation history. Saved learning memories are stored separately. You can turn off learning-progress personalization and saved-memory use, delete individual memories, or clear all saved memories from the AI companion. Turning a setting off stops that information from being included in future AI requests; it does not itself delete existing conversation history or saved memories. Account-data requests can be sent to the site team.

## AI service provider
Your message and the context described above are processed by our current AI provider, Groq, to generate replies. The provider''s own privacy, security and data-retention terms also apply to its processing. Please consult the provider''s current privacy information before using the AI companion. SmartStudyPro does not make a guarantee here about the provider''s retention period or use of submitted data.

## Payments and other platform services
Payment details are handled by the payment providers. SmartStudyPro does not store card numbers. Other information is used to operate your account, provide courses and resources, record learning progress, fulfil orders and protect the service.

## Your choices
You can use the AI companion with personalization and saved memory turned off. You can change these settings at any time from the AI companion. You can also contact SmartStudyPro through the Contact page with questions or requests about your personal information.')
WHERE id IN (SELECT published_revision_id FROM pages WHERE slug = 'privacy' AND published_revision_id IS NOT NULL)
  AND json_extract(content_snapshot_json, '$.blocks[0].type') = 'text';

UPDATE page_blocks AS pb
SET content_json = json_set(content_json, '$.body', 'This policy explains how SmartStudyPro uses information when you use the AI learning companion. It should be reviewed by a qualified privacy professional for the laws and requirements that apply to your organisation and users.

## Information used by the AI companion
When you send a message, SmartStudyPro sends that message and up to the eight most recent messages in the same conversation to its AI service provider (currently Groq) to generate a response. Depending on the question, SmartStudyPro may also send relevant excerpts from lessons in courses you are enrolled in and basic details of published course listings.

## Optional learning personalization
Personalization is off unless you turn it on in the AI companion. If enabled, the AI may receive a limited summary of your enrolled courses and lesson progress. Saved AI memory is a separate optional setting. Only the short learning preferences, goals or current focus items you explicitly save are included when saved-memory use is enabled. SmartStudyPro does not automatically turn conversations into long-term memories.

## Information not included as AI context
SmartStudyPro does not intentionally include your password, authentication tokens, payment-card or mobile-money details, private messages with other users, or unrelated account records in AI prompts. Do not enter sensitive personal information into the AI chat or saved memories.

## Conversations and saved memories
AI conversations are stored in your SmartStudyPro account so you can view your conversation history. Saved learning memories are stored separately. You can turn off learning-progress personalization and saved-memory use, delete individual memories, or clear all saved memories from the AI companion. Turning a setting off stops that information from being included in future AI requests; it does not itself delete existing conversation history or saved memories. Account-data requests can be sent to the site team.

## AI service provider
Your message and the context described above are processed by our current AI provider, Groq, to generate replies. The provider''s own privacy, security and data-retention terms also apply to its processing. Please consult the provider''s current privacy information before using the AI companion. SmartStudyPro does not make a guarantee here about the provider''s retention period or use of submitted data.

## Payments and other platform services
Payment details are handled by the payment providers. SmartStudyPro does not store card numbers. Other information is used to operate your account, provide courses and resources, record learning progress, fulfil orders and protect the service.

## Your choices
You can use the AI companion with personalization and saved memory turned off. You can change these settings at any time from the AI companion. You can also contact SmartStudyPro through the Contact page with questions or requests about your personal information.')
WHERE pb.page_id IN (SELECT id FROM pages WHERE slug = 'privacy')
  AND pb.block_type = 'text'
  AND pb.position = (SELECT MIN(position) FROM page_blocks WHERE page_id = pb.page_id AND block_type = 'text');
